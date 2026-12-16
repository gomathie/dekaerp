<?php

namespace Systems365\Assistant\Support;

use Closure;
use Illuminate\Support\Carbon;
use Systems365\Account\Enums\PaymentType;
use Systems365\Inventory\Enums\OperationType;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;
use Systems365\Inventory\Filament\OverviewCard as InventoryOverviewCard;
use Systems365\Invoice\Filament\Pages\Invoices;
use Systems365\Invoice\Filament\Widgets\OverviewCashFlowChart;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Purchase\Filament\Admin\Widgets\PurchaseHeadlineWidget;
use Systems365\Sale\Filament\Widgets\SaleHeadlineWidget;
use Systems365\Support\Filament\DashboardTrend;

/**
 * What Deka AI may chart (user, 2026-12-14: "free charts from any
 * question"). The model chooses a measure from this list, a period length and
 * months or weeks; it never chooses what is read.
 *
 * Each measure is a module's own existing rule (the dashboard figure and its
 * six-month chart), read through that module's public entry point, and is
 * offered only to someone who may see that dashboard in this company. A new
 * measure needs both: an existing rule to call, and the same visibility as
 * the screen that shows it. Never compute a figure here.
 */
class ChartMeasures
{
    public const MAX_MONTHS = 12;

    public const MAX_WEEKS = 12;

    /**
     * @return array<string, array{label: string, money: bool, value: Closure(Carbon, Carbon): float}>
     */
    public static function available(): array
    {
        return array_filter(
            static::all(),
            fn (array $measure): bool => ($measure['visible'])(),
        );
    }

    /**
     * @return array<string, array{label: string, money: bool, visible: Closure(): bool, value: Closure(Carbon, Carbon): float}>
     */
    protected static function all(): array
    {
        $measures = [];

        if (class_exists(SaleHeadlineWidget::class)) {
            $measures['sales'] = [
                'label'   => __('assistant::assistant.charts.sales'),
                'money'   => true,
                'visible' => fn (): bool => SaleHeadlineWidget::canView(),
                'value'   => fn (Carbon $start, Carbon $end): float => SaleHeadlineWidget::revenueOver($start, $end),
            ];
        }

        if (class_exists(PurchaseHeadlineWidget::class)) {
            $measures['purchases'] = [
                'label'   => __('assistant::assistant.charts.purchases'),
                'money'   => true,
                'visible' => fn (): bool => PurchaseHeadlineWidget::canView(),
                'value'   => fn (Carbon $start, Carbon $end): float => PurchaseHeadlineWidget::spendOver($start, $end),
            ];
        }

        if (class_exists(OverviewCashFlowChart::class) && class_exists(Invoices::class)) {
            // The money dashboard's rule (Invoices::canAccess(): module, page
            // permission and the per-user money switch).
            foreach (['money_in' => PaymentType::RECEIVE, 'money_out' => PaymentType::SEND] as $key => $type) {
                $measures[$key] = [
                    'label'   => __('assistant::assistant.charts.'.str_replace('_', '-', $key)),
                    'money'   => true,
                    'visible' => fn (): bool => Invoices::canAccess(),
                    'value'   => fn (Carbon $start, Carbon $end): float => OverviewCashFlowChart::moneyOver($type, $start, $end),
                ];
            }
        }

        if (class_exists(InventoryOverviewCard::class)) {
            foreach ([
                'deliveries_done' => [OperationType::OUTGOING, DeliveryResource::class],
                'receipts_done'   => [OperationType::INCOMING, ReceiptResource::class],
            ] as $key => [$type, $resource]) {
                $measures[$key] = [
                    'label'   => __('assistant::assistant.charts.'.str_replace('_', '-', $key)),
                    'money'   => false,
                    'visible' => fn (): bool => PluginEntitlement::enabledForCurrent('inventories') && $resource::canViewAny(),
                    'value'   => fn (Carbon $start, Carbon $end): float => (float) InventoryOverviewCard::doneBetween($start, $end, $type),
                ];
            }
        }

        return $measures;
    }

    /**
     * The periods, oldest first, the last one ending now.
     *
     * @return list<array{0: Carbon, 1: Carbon, 2: string}>
     */
    public static function periods(string $by, int $count, ?Carbon $today = null): array
    {
        $today ??= now();
        $periods = [];

        if ($by === 'week') {
            $count = max(2, min(self::MAX_WEEKS, $count));

            for ($i = $count - 1; $i >= 0; $i--) {
                $start = $today->copy()->startOfWeek()->subWeeks($i);
                $end = $i === 0 ? $today->copy() : $start->copy()->endOfWeek();
                $periods[] = [$start, $end, $start->translatedFormat('j M')];
            }

            return $periods;
        }

        $count = max(2, min(self::MAX_MONTHS, $count));
        $spansYears = $today->copy()->startOfMonth()->subMonths($count - 1)->year !== $today->year;

        for ($i = $count - 1; $i >= 0; $i--) {
            $start = $today->copy()->startOfMonth()->subMonths($i);
            $end = $i === 0 ? $today->copy() : $start->copy()->endOfMonth();
            $periods[] = [$start, $end, $start->translatedFormat($spansYears ? 'M Y' : 'M')];
        }

        return $periods;
    }

    /**
     * How a value is printed under its bar: the dashboard's own line
     * (DashboardTrend::axisValue()) for money, a plain count otherwise.
     */
    public static function display(float $value, bool $money): string
    {
        return $money ? DashboardTrend::axisValue($value) : number_format($value);
    }
}
