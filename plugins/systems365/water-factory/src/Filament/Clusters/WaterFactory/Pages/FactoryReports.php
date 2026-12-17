<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages;

use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Systems365\Account\Models\CashHandover;
use Systems365\Account\Models\Payment;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\ValuationLayer;
use Systems365\Support\Filament\Concerns\ChecksPagePermission;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Production, yield, cost per bag, held lots, shortages and collections
 * (plan 11 WF-10). Figures are read from the same records the ledger uses.
 */
class FactoryReports extends Page
{
    use ChecksPagePermission;
    use HasPageShield;

    protected static ?string $cluster = WaterFactory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'reports';

    protected string $view = 'water-factory::filament.clusters.water-factory.pages.reports';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/pages/reports';

    public static function canAccess(): bool
    {
        return WaterFactoryAccess::enabledForCurrent() && static::hasPagePermission();
    }

    protected static function getPagePermission(): ?string
    {
        return 'page_water_factory_factory_reports';
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public function getTitle(): string
    {
        return __(static::$lang.'.title');
    }

    /**
     * @return array<string, mixed>
     */
    public function figures(): array
    {
        $companyId = app(CompanyContext::class)->currentId();

        $shifts = Shift::query()
            ->where('company_id', $companyId)
            ->where('state', ShiftState::SUBMITTED)
            ->get();

        $good = (int) $shifts->sum('good_bags');
        $rejected = (int) $shifts->sum('rejected_sachets');
        $sachets = ($good * 30) + $rejected;
        $orderIds = $shifts->pluck('order_id')->filter()->all();
        $moveIds = $orderIds === []
            ? []
            : Move::query()->where('company_id', $companyId)->whereIn('order_id', $orderIds)->pluck('id')->all();
        $layers = $moveIds === []
            ? collect()
            : ValuationLayer::query()->where('company_id', $companyId)->whereIn('move_id', $moveIds)->where('quantity', '>', 0)->get();
        $layerQty = (float) $layers->sum('quantity');
        $layerValue = (float) $layers->sum('value');

        return [
            'shifts'       => $shifts->count(),
            'good_bags'    => $good,
            'yield'        => $sachets > 0 ? round(($good * 30) / $sachets, 4) : null,
            'cost_per_bag' => $layerQty > 0 ? round($layerValue / $layerQty, 4) : null,
            'held_lots'    => Lot::query()->where('company_id', $companyId)->where('quality_state', LotQualityState::HELD)->count(),
            // Shortages only: an overage (negative difference) must not
            // hide a shortage in the total (review 2026-12-16).
            'shortages'    => (float) CashHandover::query()->where('company_id', $companyId)->where('difference', '>', 0)->sum('difference'),
            'pending'      => (float) Payment::query()->where('company_id', $companyId)->where('verification_state', 'pending')->where('state', '!=', 'canceled')->sum('amount'),
            'materials'    => true,
        ];
    }
}
