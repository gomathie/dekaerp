<?php

namespace Systems365\CustomerMessage;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Systems365\CustomerMessage\Console\Commands\SendDueMessages;
use Systems365\CustomerMessage\Filament\PartnerContributions;
use Systems365\CustomerMessage\Models\Message;
use Systems365\CustomerMessage\Policies\MessagePolicy;
use Systems365\CustomerMessage\Support\CustomerMessageAccess;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;

class CustomerMessageServiceProvider extends PackageServiceProvider
{
    public static string $name = 'customer-messages';

    public static string $viewNamespace = 'customer-messages';

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasRoutes(['web'])
            ->hasMigrations([
                '2026_12_05_000001_create_customer_messages_company_settings_table',
                '2026_12_05_000002_create_customer_messages_messages_table',
                '2026_12_05_000003_create_customer_messages_recipients_table',
                '2026_12_05_000004_create_customer_messages_opt_outs_table',
            ])
            ->runsMigrations()
            ->hasDependencies(['contacts'])
            ->hasCommand(SendDueMessages::class)
            ->hasSeeder('Systems365\\CustomerMessage\\Database\\Seeders\\DatabaseSeeder')
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->installDependencies()
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command): void {
                $command->endWith(function (): void {
                    CustomerMessageAccess::flush();
                });
            })
            ->icon('customer-messages');
    }

    public function packageBooted(): void
    {
        Gate::policy(Message::class, MessagePolicy::class);

        PartnerContributions::register();
    }

    public function packageRegistered(): void
    {
        $this->app->scoped(CustomerMessageAccess::class);

        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(CustomerMessagePlugin::make());
        });

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('customer-messages:send-due')
                ->everyMinute()
                ->withoutOverlapping()
                ->when(fn (): bool => Package::isPluginInstalled(static::$name));
        });
    }
}
