<?php

namespace Systems365\Invoice;

use Filament\Panel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\ExpenseRecorder;
use Systems365\Invoice\Console\Commands\InvoiceRecurringTemplates;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource\Actions\MakeRecurringAction;
use Systems365\Invoice\Filament\Overview\InvoiceAttention;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\Invoice\Filament\Pages\Invoices;
use Systems365\Invoice\Filament\Pages\Overview;
use Systems365\Invoice\Filament\Widgets\InvoiceHeadlineWidget;
use Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart;
use Systems365\Invoice\Livewire\InvoiceSummary;
use Systems365\Invoice\Models\Expense;
use Systems365\Invoice\Models\RecurringInvoiceTemplate;
use Systems365\Invoice\Policies\RecurringInvoiceTemplatePolicy;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Filament\Contributions\DashboardBannerRegistry;
use Systems365\Support\Services\AppCapabilities;

class InvoiceServiceProvider extends PackageServiceProvider
{
    public static string $name = 'invoices';

    /**
     * The action registry is static and packageBooted() runs more than
     * once (install flow, test bootstrap): register once, or the menu item
     * appears twice.
     */
    protected static bool $invoiceActionsRegistered = false;

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasTranslations()
            ->hasViews()
            ->runsMigrations()
            ->hasMigrations([
                '2026_11_26_120000_create_recurring_invoice_templates_table',
                '2026_11_26_120001_create_recurring_invoice_lines_table',
                '2026_11_26_120002_create_recurring_invoice_periods_table',
            ])
            ->hasRoute('api')
            ->hasCommands([InvoiceRecurringTemplates::class])
            ->hasDependencies([
                'accounts',
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->installDependencies()
                    // Invoices owns tables since recurring invoices (2026-11-26);
                    // without this a fresh install never creates them.
                    ->runsMigrations()
                    ->runsSeeders();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {})
            ->icon('invoices');
    }

    public function packageBooted(): void
    {
        Gate::policy(RecurringInvoiceTemplate::class, RecurringInvoiceTemplatePolicy::class);

        $this->app->booted(function (): void {
            if (! $this->app->runningInConsole() || ! $this->app->bound(Schedule::class)) {
                return;
            }

            $this->app->make(Schedule::class)
                ->command('invoices:generate-recurring')
                ->dailyAt('02:15')
                ->withoutOverlapping();
        });

        Livewire::component('invoice-invoice-summary', InvoiceSummary::class);

        // The Invoices tab on every customer and contact screen (user,
        // 2026-11-22). Customer invoices and credit notes only: unscoped, a
        // "partner_id" relation lists bills and entries too (UF-028). Named
        // apart from "invoices", which other contact models may define.
        Partner::resolveRelationUsing(
            'customerInvoices',
            fn ($partner) => $partner->hasMany(Move::class, 'partner_id')
                ->whereIn('move_type', [MoveType::OUT_INVOICE, MoveType::OUT_REFUND]),
        );

        // The Invoices section of the combined Overview dashboard. Keyed, so
        // a second packageBooted() replaces it rather than adding a copy.
        OverviewRegistry::register(
            'invoices',
            fn (): string => __('invoices::filament/pages/overview.sections.invoices'),
            Invoices::sectionWidgets(),
            fn (): array => Invoices::sectionFilterFields(),
            fn (): bool  => Invoices::canAccess(),
            sort: 30,
            headline: InvoiceHeadlineWidget::class,
            attention: fn (): array => InvoiceAttention::items(),
            actions: fn (): array => InvoiceAttention::actions(),
            // DB-4 layout (approved mockup, 2026-11-23).
            columns: 6,
            // DB-10 (user, 2026-12-13): Invoices sits with Sales and Purchases.
            group: OverviewRegistry::GROUP_SALES_PURCHASES,
            // The mobile app's day (2026-12-19): the cash chart's own rule and
            // permission, and the Owed to you card's.
            today: fn (Carbon $start, Carbon $end): array => [
                ...(OverviewCashFlowChart::canView() ? [
                    'cash_in'  => OverviewCashFlowChart::moneyOver(PaymentType::RECEIVE, $start, $end),
                    'cash_out' => OverviewCashFlowChart::moneyOver(PaymentType::SEND, $start, $end),
                ] : []),
                'owed_to_you' => InvoiceHeadlineWidget::owedByCustomers(),
            ],
        );

        // The greeting's "today" line and quick actions come from the same
        // registry the Needs attention list reads (support cannot name
        // Invoices, so the contribution goes this way round).
        DashboardBannerRegistry::summary('overview', fn (): array => OverviewRegistry::attentionItems());

        DashboardBannerRegistry::actions('overview', fn (): array => OverviewRegistry::quickActions());

        // The mobile app (`GET /me`). Owner home is the Overview's own rule
        // (a section the person may see, and the dashboard switches);
        // expenses are the Expenses screen's create policy and module.
        AppCapabilities::flag('owner_home', fn (User $user, int $companyId): bool => Overview::isAvailable() && Overview::canAccess());
        AppCapabilities::flag('expenses', fn (User $user, int $companyId): bool => PluginEntitlement::enabledForCompany(ExpenseRecorder::MODULE, $companyId)
            && $user->can('create', Expense::class));

        // IZ-7 (invoice parity plan): "Make recurring" in the customer invoice's More menu.
        if (! static::$invoiceActionsRegistered) {
            static::$invoiceActionsRegistered = true;

            InvoiceSchemaRegistry::actions('view.more', fn (): array => [MakeRecurringAction::make()]);
        }
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(InvoicePlugin::make());
        });
    }
}
