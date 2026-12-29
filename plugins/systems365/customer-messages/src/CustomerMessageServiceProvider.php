<?php

namespace Systems365\CustomerMessage;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Systems365\CustomerMessage\Console\Commands\SendDueMessages;
use Systems365\CustomerMessage\Filament\PartnerContributions;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Policies\MessagePolicy;
use Systems365\CustomerMessage\Services\MessageSender;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Support\Services\ScheduledWork;

/**
 * Messages to a company's own customers, part of Contacts for every company
 * (user, 2026-12-07: "merge into Contacts, available to every company").
 *
 * `isCore()` so nothing has to be installed or granted: a normal deploy's
 * `migrate` creates the tables, and the routes, the pages and the minute
 * command are always registered. A core plugin has no row in `plugins`
 * (Plugin::getAllPluginPackages() skips it), so nothing here may ask
 * Package::isPluginInstalled(): it is always false for a core plugin and
 * would switch the feature off for everyone.
 */
class CustomerMessageServiceProvider extends PackageServiceProvider
{
    public static string $name = 'customer-messages';

    public static string $viewNamespace = 'customer-messages';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->isCore()
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes(['web'])
            ->hasMigrations([
                '2026_12_05_000001_create_customer_messages_company_settings_table',
                '2026_12_05_000002_create_customer_messages_messages_table',
                '2026_12_05_000003_create_customer_messages_recipients_table',
                '2026_12_05_000004_create_customer_messages_opt_outs_table',
                // Part of Contacts for every company (user, 2026-12-07).
                '2026_12_07_000001_make_customer_messages_part_of_contacts',
            ])
            ->runsMigrations()
            ->hasCommand(SendDueMessages::class);
    }

    public function packageBooted(): void
    {
        Gate::policy(Message::class, MessagePolicy::class);

        PartnerContributions::register();
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(CustomerMessagePlugin::make());
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Not gated on Package::isPluginInstalled(): that is false for a
            // core plugin, so no scheduled message would ever leave. The
            // table check only covers the minutes between a deploy's code
            // going live and its `migrate` finishing.
            // Shared interval (2026-12-28): every minute kept the app awake all day.
            ScheduledWork::frequently($schedule->command('customer-messages:send-due'))
                ->withoutOverlapping()
                ->when(fn (): bool => Schema::hasTable('customer_messages_messages')
                    && ScheduledWork::waiting(fn (): bool => app(MessageSender::class)->hasDue()));
        });
    }
}
