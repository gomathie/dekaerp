<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Carbon;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Enums\BaggerPayBasis;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\BaggerLine;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Models\Shift;

/**
 * The daily closing report and the bagger output and pay report (plan 13
 * GF-10, §6.6, §6.8).
 *
 * Read only, and only from the records: the day's figures are
 * `FactoryDays::figures()` (never a second formula), a closed day shows what
 * was stored when it closed, and pay is finished bags x the bagger's rate for
 * per-bag baggers only. Every query filters the company explicitly past the
 * scopes, so the report is the same whoever reads it.
 */
class ClosingReports
{
    /**
     * @return array<string, mixed>
     */
    public function day(Company $company, Carbon|string $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $closed = FactoryDay::withoutGlobalScopes()->where('company_id', $company->id)->where('business_date', $date)->first();

        // A closed day reports what it closed with; an open one the live figures.
        $figures = $closed
            ? [
                'opening'     => (float) $closed->opening, 'produced' => (float) $closed->produced,
                'loaded_gate' => (float) $closed->loaded_gate, 'loaded_trucks' => (float) $closed->loaded_trucks,
                'expected'    => (float) $closed->expected, 'open_shifts' => 0, 'unclosed_before' => false,
            ]
            : app(FactoryDays::class)->figures($company, $date);

        $sales = GateSale::withoutGlobalScopes()->where('company_id', $company->id)->whereDate('created_at', $date)->get();
        $loads = GateLoad::withoutGlobalScopes()->where('company_id', $company->id)->whereDate('business_date', $date)->get();
        $collections = GateCollection::withoutGlobalScopes()->where('company_id', $company->id)->whereDate('collected_at', $date)->get();

        return [
            'date'           => $date,
            'closed'         => $closed !== null,
            'figures'        => $figures,
            'floor_count'    => $closed ? (float) $closed->floor_count : null,
            'variance'       => $closed ? (float) $closed->variance : null,
            'shifts'         => Shift::withoutGlobalScopes()->where('company_id', $company->id)->whereDate('produced_on', $date)->where('state', ShiftState::SUBMITTED)->count(),
            'sales_count'    => $sales->count(),
            'sales_bags'     => (int) $sales->sum('quantity'),
            'sales_paid'     => round((float) $sales->where('on_credit', false)->sum(fn (GateSale $sale): float => $sale->quantity * (float) $sale->price_unit), 2),
            'sales_credit'   => round((float) $sales->where('on_credit', true)->sum(fn (GateSale $sale): float => $sale->quantity * (float) $sale->price_unit), 2),
            'loads_count'    => $loads->count(),
            'loads_bags'     => (int) $loads->sum('quantity'),
            'loads_waiting'  => $loads->where('invoice_state', 'waiting')->count(),
            'money_recorded' => round((float) $collections->sum('amount'), 2),
            'money_held'     => round((float) $collections->where('state', 'held')->sum('amount'), 2),
            'differences'    => Difference::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereDate('created_at', $date)
                ->orderBy('id')
                ->get(),
            'currency'       => $company->currency?->symbol,
        ];
    }

    /**
     * One row per bagger with output in the period; pay only for per-bag
     * baggers (fixed-pay baggers show output only, D-GF-6). Archived baggers
     * still appear: they finished those bags.
     *
     * @return list<array{bagger: string, basis: BaggerPayBasis, rate: float|null, shifts: int, finished: int, pay: float|null}>
     */
    public function baggers(Company $company, Carbon|string $from, Carbon|string $to): array
    {
        $shiftIds = Shift::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('state', ShiftState::SUBMITTED)
            ->whereBetween('produced_on', [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()])
            ->pluck('id');

        $lines = BaggerLine::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereIn('shift_id', $shiftIds)
            ->get()
            ->groupBy('bagger_id');

        $baggers = Bagger::withoutGlobalScopes()->withTrashed()->where('company_id', $company->id)->whereIn('id', $lines->keys())->orderBy('name')->get();

        return $baggers->map(function (Bagger $bagger) use ($lines): array {
            $rows = $lines->get($bagger->id);
            $finished = (int) $rows->sum('finished');
            $perBag = $bagger->pay_basis === BaggerPayBasis::PER_BAG;

            return [
                'bagger'   => $bagger->name,
                'basis'    => $bagger->pay_basis,
                'rate'     => $perBag ? (float) $bagger->rate_per_bag : null,
                'shifts'   => $rows->pluck('shift_id')->unique()->count(),
                'finished' => $finished,
                'pay'      => $perBag ? round($finished * (float) $bagger->rate_per_bag, 2) : null,
            ];
        })->values()->all();
    }
}
