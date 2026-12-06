<?php

namespace Systems365\Accounting\Filament\Pages;

use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Systems365\Accounting\Filament\Widgets\JournalChartsWidget;
use Systems365\Accounting\Services\MonthlySummary;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Enums\NavigationGroup;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Filament\Contracts\ShowsDashboardBanner;
use Systems365\Support\Filament\DashboardAccess;
use Systems365\Support\Support\ReportPdf;

class Overview extends Page implements ShowsDashboardBanner
{
    use ChecksPagePermission;
    use HasPageShield;

    protected static ?string $slug = 'accounting/overview';

    protected string $view = 'accounting::filament.pages.overview';

    protected static function getPagePermission(): ?string
    {
        return 'page_accounting_overview';
    }

    public static function getNavigationLabel(): string
    {
        return __('accounting::filament/pages/overview.navigation.title');
    }

    public static function getNavigationGroup(): string|\UnitEnum
    {
        return NavigationGroup::Accounting;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            JournalChartsWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('monthlySummary')
                ->label(__('accounting::monthly-summary.action'))
                ->icon('heroicon-o-document-arrow-down')
                ->schema([
                    DatePicker::make('month')
                        ->label(__('accounting::monthly-summary.month-picker'))
                        ->default(now()->subMonth()->startOfMonth())
                        ->displayFormat('F Y')
                        ->native(false)
                        ->required(),
                ])
                // The Accounting overview owns money reporting and already applies its Shield page permission.
                ->action(fn (array $data): StreamedResponse => ReportPdf::download(app(MonthlySummary::class)->report($data['month']))),
        ];
    }

    public static function canAccess(): bool
    {
        return PluginEntitlement::enabledForCurrent('accounting')
            && static::hasPagePermission()
            // The same two switches as the other money dashboards (user,
            // 2026-11-25). Off hides this page, its widgets and the
            // Accounting section of the combined Overview.
            && DashboardAccess::mayViewMoney();
    }
}
