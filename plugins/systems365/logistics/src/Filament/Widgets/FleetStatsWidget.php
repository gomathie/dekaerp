<?php

namespace Systems365\Logistics\Filament\Widgets;

use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\FleetKpis;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * What is on the road, what is free to send, and how the fleet was used
 * over the last 30 days (WP-25: availability, utilisation, on time).
 *
 * "Available" means active and not already on a trip that is out. A driver
 * with an expired licence is counted as unavailable, because DispatchService
 * refuses to dispatch them - a dashboard that counted them free would send a
 * dispatcher looking for a driver they cannot use.
 */
class FleetStatsWidget extends BaseWidget
{
    use HasWidgetShield;

    // At most every 5 minutes (dashboard plan DB-6, 2026-11-23): Filament's 5-second
    // default, and the 15/60-second values here, re-ran every query of every open
    // dashboard many times a minute (the Overview's Sentry DEKAERP-11).
    protected ?string $pollingInterval = '300s';

    protected static ?int $sort = 2;

    protected static string $lang = 'logistics::filament/widgets/fleet-stats';

    /** A trip that is out: dispatched or under way. */
    public const ON_ROAD = [TripState::DISPATCHED, TripState::IN_PROGRESS];

    protected static function getPagePermission(): ?string
    {
        return 'widget_logistics_fleet_stats_widget';
    }

    public static function canView(): bool
    {
        return LogisticsAccess::enabledForCurrent()
            && (auth()->user()?->can('view_any_logistics_trip') ?? false);
    }

    protected function getHeading(): ?string
    {
        return __(static::$lang.'.heading');
    }

    protected function getStats(): array
    {
        $tripCounts = Trip::query()
            ->select('state', DB::raw('count(*) as aggregate'))
            ->groupBy('state')
            ->pluck('aggregate', 'state')
            ->map(fn ($count): int => (int) $count)
            ->all();

        $fleet = app(FleetKpis::class)->forPeriod(today()->subDays(29), today())['fleet'];

        $onRoad = ($tripCounts[TripState::DISPATCHED->value] ?? 0)
            + ($tripCounts[TripState::IN_PROGRESS->value] ?? 0);

        return [
            Stat::make(__(static::$lang.'.stats.active-trips'), $onRoad)
                ->icon('heroicon-o-map')
                ->color('primary'),

            Stat::make(__(static::$lang.'.stats.planned-trips'), $tripCounts[TripState::PLANNED->value] ?? 0)
                ->icon('heroicon-o-calendar'),

            // WP-25: the fleet figures, last 30 days, from FleetKpis (the
            // one place they are worked out). The bare "vehicles available"
            // count stays as the availability tile's second line.
            Stat::make(__(static::$lang.'.kpis.availability'), $this->percent($fleet['availability']))
                ->description(__(static::$lang.'.kpis.availability-description', ['count' => $this->availableVehicles()]))
                ->icon('heroicon-o-truck')
                ->color('success'),

            Stat::make(__(static::$lang.'.kpis.utilisation'), $this->percent($fleet['utilisation']))
                ->description(__(static::$lang.'.kpis.utilisation-description'))
                ->icon('heroicon-o-chart-bar'),

            Stat::make(__(static::$lang.'.kpis.on-time'), $this->percent($fleet['on_time_rate']))
                ->description(__(static::$lang.'.kpis.on-time-description'))
                ->icon('heroicon-o-clock'),

            Stat::make(__(static::$lang.'.stats.available-drivers'), $this->availableDrivers())
                ->icon('heroicon-o-identification')
                ->color('success'),
        ];
    }

    /**
     * "Not measured" rather than 0 %: no data is not an idle fleet.
     */
    protected function percent(?float $value): string
    {
        return $value === null
            ? __(static::$lang.'.kpis.not-measured')
            : number_format($value, 1).' %';
    }

    protected function availableVehicles(): int
    {
        return Vehicle::query()
            ->where('is_active', true)
            ->whereDoesntHave('trips', fn ($query) => $query->whereIn('state', static::ON_ROAD))
            ->count();
    }

    /**
     * Trips on the road: the "Active trips" tile's own count, public so the
     * mobile app's owner Home (2026-12-30) reads this rule, not a copy.
     */
    public static function onRoadTrips(): int
    {
        return Trip::query()->whereIn('state', static::ON_ROAD)->count();
    }

    /**
     * Vehicles out on a trip: the other side of availableVehicles()' trip
     * condition, so "out" and "available" can never overlap.
     */
    public static function vehiclesOut(): int
    {
        return Vehicle::query()
            ->whereHas('trips', fn ($query) => $query->whereIn('state', static::ON_ROAD))
            ->count();
    }

    protected function availableDrivers(): int
    {
        return Driver::query()
            ->where('is_active', true)
            // Matches DispatchService::assertDispatchable(): an expired licence
            // blocks dispatch, so such a driver is not available.
            ->where(fn ($query) => $query
                ->whereNull('license_expires_at')
                ->orWhereDate('license_expires_at', '>=', today()))
            ->whereDoesntHave('trips', fn ($query) => $query->whereIn('state', [
                TripState::DISPATCHED,
                TripState::IN_PROGRESS,
            ]))
            ->count();
    }
}
