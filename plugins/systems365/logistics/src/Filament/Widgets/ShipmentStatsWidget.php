<?php

namespace Systems365\Logistics\Filament\Widgets;

use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\CarbonInterface;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Systems365\Logistics\Enums\ShipmentEventType;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * Today's operational picture, in one query.
 *
 * Every figure comes from a single grouped count rather than one query per
 * stat. Nine separate counts would be nine round trips to a managed database
 * on every dashboard load, for every user, and the dashboard is the first
 * screen most people open.
 *
 * Rows are company-scoped by CompanyScope on the model; nothing here removes
 * that scope.
 */
class ShipmentStatsWidget extends BaseWidget
{
    use HasWidgetShield;

    // At most every 5 minutes (dashboard plan DB-6, 2026-11-23): Filament's 5-second
    // default, and the 15/60-second values here, re-ran every query of every open
    // dashboard many times a minute (the Overview's Sentry DEKAERP-11).
    protected ?string $pollingInterval = '300s';

    protected static ?int $sort = 1;

    protected static string $lang = 'logistics::filament/widgets/shipment-stats';

    protected static function getPagePermission(): ?string
    {
        return 'widget_logistics_shipment_stats_widget';
    }

    public static function canView(): bool
    {
        // Hidden entirely for a company that does not do logistics, like every
        // other Logistics screen.
        return LogisticsAccess::enabledForCurrent()
            && (auth()->user()?->can('view_any_logistics_shipment') ?? false);
    }

    protected function getHeading(): ?string
    {
        return __(static::$lang.'.heading');
    }

    protected function getStats(): array
    {
        $counts = $this->stateCounts();

        return [
            Stat::make(__(static::$lang.'.stats.created-today'), $this->createdToday())
                ->icon('heroicon-o-plus-circle'),

            Stat::make(__(static::$lang.'.stats.awaiting-pickup'), $counts[ShipmentState::AWAITING_PICKUP->value] ?? 0)
                ->icon('heroicon-o-clock')
                ->color('info'),

            // Picked up counts as in transit (dashboard plan DB-2,
            // 2026-11-23): no tile showed a picked-up shipment, while the
            // Overview's "On the road" counted it. Now On the road = In
            // transit + Out for delivery.
            Stat::make(__(static::$lang.'.stats.in-transit'), ($counts[ShipmentState::PICKED_UP->value] ?? 0) + ($counts[ShipmentState::IN_TRANSIT->value] ?? 0))
                ->icon('heroicon-o-truck')
                ->color('primary'),

            Stat::make(__(static::$lang.'.stats.out-for-delivery'), $counts[ShipmentState::OUT_FOR_DELIVERY->value] ?? 0)
                ->icon('heroicon-o-map-pin')
                ->color('warning'),

            Stat::make(__(static::$lang.'.stats.delivered-today'), $this->deliveredToday())
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make(__(static::$lang.'.stats.overdue'), $this->overdue())
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger'),

            Stat::make(__(static::$lang.'.stats.failed'), $counts[ShipmentState::FAILED_DELIVERY->value] ?? 0)
                ->icon('heroicon-o-x-circle')
                ->color('danger'),
        ];
    }

    /**
     * One grouped count for every state.
     *
     * @return array<string, int>
     */
    protected function stateCounts(): array
    {
        return Shipment::query()
            ->select('state', DB::raw('count(*) as aggregate'))
            ->groupBy('state')
            ->pluck('aggregate', 'state')
            ->map(fn ($count): int => (int) $count)
            ->all();
    }

    protected function createdToday(): int
    {
        return Shipment::query()->whereDate('created_at', today())->count();
    }

    protected function deliveredToday(): int
    {
        return static::deliveredOn(today());
    }

    /**
     * Shipments delivered on one day: the "Delivered today" tile's rule,
     * public so the mobile app's owner Home (2026-12-30) reads it for today
     * and yesterday instead of a copy.
     */
    public static function deliveredOn(CarbonInterface $day): int
    {
        return Shipment::query()
            ->where('state', ShipmentState::DELIVERED)
            ->whereDate('actual_delivery_at', $day)
            ->count();
    }

    /**
     * Shipments whose delivery failed on one day, by the failure on their
     * timeline (ShipmentWorkflow writes it on every failed transition). The
     * "Failed" tile counts shipments failed now, which has no day; a
     * shipment retried and delivered since still failed that day.
     */
    public static function failedOn(CarbonInterface $day): int
    {
        return Shipment::query()
            ->whereHas('events', fn ($query) => $query
                ->where('type', ShipmentEventType::DELIVERY_FAILED)
                ->whereDate('occurred_at', $day))
            ->count();
    }

    /**
     * Past its expected delivery and still open.
     */
    protected function overdue(): int
    {
        return Shipment::query()
            ->whereNotNull('expected_delivery_at')
            ->where('expected_delivery_at', '<', now())
            ->whereNotIn('state', [
                ShipmentState::DELIVERED,
                ShipmentState::CANCELLED,
                ShipmentState::RETURNED,
            ])
            ->count();
    }
}
