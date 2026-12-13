<?php

namespace Systems365\Accounting;

use Filament\Panel;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Livewire\Livewire;
use Systems365\Account\Filament\Resources\InvoiceResource\Support\InvoiceSchemaRegistry;
use Systems365\Accounting\Filament\Actions\ViewJournalEntryAction;
use Systems365\Accounting\Filament\OverviewCard;
use Systems365\Accounting\Filament\Widgets\AccountingHeadlineWidget;
use Systems365\Accounting\Filament\Widgets\JournalChartWidget;
use Systems365\Accounting\Livewire\InvoiceSummary;
use Systems365\Invoice\Filament\Overview\OverviewRegistry;
use Systems365\PluginManager\Console\Commands\InstallCommand;
use Systems365\PluginManager\Console\Commands\UninstallCommand;
use Systems365\PluginManager\Package;
use Systems365\PluginManager\PackageServiceProvider;
use Systems365\Support\Filament\Contributions\DashboardCardRegistry;

class AccountingServiceProvider extends PackageServiceProvider
{
    public static string $name = 'accounting';

    public static string $viewNamespace = 'accounting';

    /**
     * The action registry is static and packageBooted() runs more than
     * once: register once, or the menu item appears twice.
     */
    protected static bool $invoiceActionsRegistered = false;

    public function configureCustomPackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasViews()
            ->hasTranslations()
            ->hasDependencies([
                'accounts',
            ])
            ->icon('accounting')
            ->hasInstallCommand(function (InstallCommand $command) {
                $command->installDependencies();
            })
            ->hasUninstallCommand(function (UninstallCommand $command) {});
    }

    public function packageBooted(): void
    {
        $this->registerCustomCss();

        $this->registerLivewireComponents();

        $this->contributeOverview();

        // IZ-7 (invoice parity plan): "View journal entry" in the customer invoice's More menu.
        if (! static::$invoiceActionsRegistered) {
            static::$invoiceActionsRegistered = true;

            InvoiceSchemaRegistry::actions('view.more', fn (): array => [ViewJournalEntryAction::make()], priority: 10);
        }
    }

    /**
     * Accounting on the combined Overview (plan A5): its card on the All tab,
     * and a section with headline figures, a "needs attention" item and a
     * quick action. The Overview belongs to Invoices, which Accounting does
     * not depend on, so the section is added only when that registry exists.
     * Both registries are keyed, so a second boot replaces, not duplicates.
     */
    protected function contributeOverview(): void
    {
        DashboardCardRegistry::card(
            'accounting',
            fn (): bool                     => OverviewCard::visible(),
            fn (array $filters = []): array => OverviewCard::data($filters),
            sort: 5,
        );

        if (! class_exists(OverviewRegistry::class)) {
            return;
        }

        OverviewRegistry::register(
            'accounting',
            fn (): string => __('accounting::filament/overview-card.label'),
            [],
            fn (): array => [],
            fn (): bool  => OverviewCard::visible(),
            sort: 35,
            headline: AccountingHeadlineWidget::class,
            attention: fn (): array => OverviewCard::attention(),
            actions: fn (): array => OverviewCard::actions(),
            // DB-10 (user, 2026-12-13): "Accounting stands on its own".
            group: OverviewRegistry::GROUP_ACCOUNTING,
        );
    }

    public function packageRegistered(): void
    {
        Panel::configureUsing(function (Panel $panel): void {
            $panel->plugin(AccountingPlugin::make());
        });
    }

    public function registerLivewireComponents()
    {
        Livewire::component('accounting-journal-chart', JournalChartWidget::class);

        Livewire::component('accounting-invoice-summary', InvoiceSummary::class);
    }

    public function registerCustomCss()
    {
        FilamentAsset::register([
            Css::make('accounting', __DIR__.'/../resources/dist/accounting.css'),
        ], 'accounting');
    }
}
