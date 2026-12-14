<?php

namespace Systems365\Inventory\Filament;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType;
use Systems365\Inventory\Filament\Clusters\Operations;
use Systems365\Inventory\Filament\Pages\Overview;
use Systems365\Inventory\Models\Operation;
use Systems365\Support\Filament\DashboardTrend;

/**
 * The Inventory card on the Overview's All tab (mockup approved by the
 * user, 2026-11-13): what the warehouse has to move today. Scopes apply
 * through the model.
 */
class OverviewCard
{
    /**
     * The Inventory overview page's own rule: module switch plus its page
     * permission. Not OperationResource::canViewAny(): Operation has no
     * policy, and Filament answers true without one, so the card showed to
     * every user, even in companies without Inventory (found 2026-11-13).
     */
    public static function visible(): bool
    {
        return Overview::canAccess();
    }

    /**
     * Transfers finished between two dates, by the date they were done;
     * only one direction when a type is given. One rule for the Operations
     * chart and Deka AI's charts (ChartMeasures).
     */
    public static function doneBetween(Carbon $start, Carbon $end, ?OperationType $type = null): int
    {
        return Operation::query()
            ->where('state', OperationState::DONE->value)
            ->whereBetween('closed_at', [$start, $end])
            ->when($type !== null, fn (Builder $query) => $query->whereHas('operationType', fn (Builder $query) => $query->where('type', $type->value)))
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $lang = 'inventories::filament/overview-card';

        $open = fn (): Builder => Operation::query()
            ->whereNotIn('state', [OperationState::DONE->value, OperationState::CANCELED->value]);

        $ofType = fn (OperationType $type): \Closure => fn (Builder $query): Builder => $query->where('type', $type->value);

        $receiptsToday = $open()
            ->whereHas('operationType', $ofType(OperationType::INCOMING))
            ->whereDate('scheduled_at', now()->toDateString())
            ->count();

        $toShip = $open()
            ->whereHas('operationType', $ofType(OperationType::OUTGOING))
            ->where('state', OperationState::ASSIGNED->value)
            ->count();

        $late = $open()->where('scheduled_at', '<', now()->startOfDay())->count();

        $all = $open()->count();
        $percent = $all > 0 ? round(($all - $late) / $all * 100) : 0;

        return [
            'label' => __($lang.'.label'),
            // The Operations section, not OperationResource::getUrl(): that
            // resource builds its URL from a record and fails without one.
            'url'   => Operations::getUrl(),
            'items' => [
                ['label' => __($lang.'.receipts-today'), 'value' => number_format($receiptsToday)],
                ['label' => __($lang.'.ready-to-ship'), 'value' => number_format($toShip)],
                ['label' => __($lang.'.late'), 'value' => number_format($late), 'tone' => $late > 0 ? 'danger' : null],
            ],
            'bar' => $all > 0 ? [
                'percent' => $percent,
                'tone'    => $percent >= 90 ? 'success' : 'warning',
                'caption' => __($lang.'.on-schedule', ['percent' => $percent]),
            ] : null,
            // The Operations tab's six-month area chart (DB-10 charts row):
            // transfers finished each month, by the date they were done.
            'chart' => fn (): ?array => DashboardTrend::chart(
                __($lang.'.chart-title'),
                fn (Carbon $start, Carbon $end): int => static::doneBetween($start, $end),
                fn (float $total): string            => trans_choice($lang.'.chart-total', (int) $total, ['count' => number_format($total)]),
            ),
        ];
    }
}
