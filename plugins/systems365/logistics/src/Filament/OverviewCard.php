<?php

namespace Systems365\Logistics\Filament;

use Illuminate\Support\Carbon;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource;
use Systems365\Logistics\Models\Shipment;
use Systems365\Support\Filament\DashboardTrend;

/**
 * The Logistics card on the Overview's All tab (mockup approved by the
 * user, 2026-11-13). Visibility is ShipmentResource::canViewAny(), which
 * carries the Logistics module switch and permission. "On time" counts
 * only deliveries with a promised date, so a missing date is not called
 * late or on time (the WP-11 rule).
 */
class OverviewCard
{
    public static function visible(): bool
    {
        return ShipmentResource::canViewAny();
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $lang = 'logistics::filament/overview-card';

        $moving = Shipment::query()->whereIn('state', [
            ShipmentState::PICKED_UP->value,
            ShipmentState::IN_TRANSIT->value,
            ShipmentState::OUT_FOR_DELIVERY->value,
        ])->count();

        $failed = Shipment::query()->where('state', ShipmentState::FAILED_DELIVERY->value)->count();

        $deliveredThisMonth = Shipment::query()
            ->where('state', ShipmentState::DELIVERED->value)
            ->where('actual_delivery_at', '>=', now()->startOfMonth())
            ->whereNotNull('expected_delivery_at');

        $delivered = (clone $deliveredThisMonth)->count();
        $late = (clone $deliveredThisMonth)->whereColumn('actual_delivery_at', '>', 'expected_delivery_at')->count();

        $percent = $delivered > 0 ? round(($delivered - $late) / $delivered * 100) : 0;

        return [
            'label' => __($lang.'.label'),
            'url'   => ShipmentResource::getUrl('index'),
            'items' => [
                ['label' => __($lang.'.in-transit'), 'value' => number_format($moving)],
                ['label' => __($lang.'.late'), 'value' => number_format($late), 'tone' => $late > 0 ? 'danger' : null],
                ['label' => __($lang.'.failed'), 'value' => number_format($failed), 'tone' => $failed > 0 ? 'warning' : null],
            ],
            'bar' => $delivered > 0 ? [
                'percent' => $percent,
                'tone'    => $percent >= 90 ? 'success' : 'warning',
                'caption' => __($lang.'.on-time', ['percent' => $percent]),
            ] : null,
            // The Operations tab's six-month area chart (DB-10 charts row):
            // shipments delivered each month. Not the on-time share the
            // mockup drew: a month with no promised dates would plot as 0%.
            'chart' => fn (): ?array => DashboardTrend::chart(
                __($lang.'.chart-title'),
                fn (Carbon $start, Carbon $end): int => Shipment::query()
                    ->where('state', ShipmentState::DELIVERED->value)
                    ->whereBetween('actual_delivery_at', [$start, $end])
                    ->count(),
                fn (float $total): string => trans_choice($lang.'.chart-total', (int) $total, ['count' => number_format($total)]),
            ),
        ];
    }
}
