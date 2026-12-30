<?php

namespace Systems365\WaterFactory\Support;

use Illuminate\Support\Carbon;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\ClosingReport;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Pages\FactoryReports;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Services\ClosingReports;

/**
 * The factory and gate blocks of the owner's Home in the mobile app
 * (2026-12-30), registered in support's HomeBlockRegistry.
 *
 * Nothing is worked out here: a day's figures are the daily closing report's
 * (`ClosingReports::day()`, itself `FactoryDays::figures()` or the stored
 * closed day), what waits for an invoice is the Loads list's "waiting" rule
 * and what is held is the gate collections' "held" state. Every read filters
 * the company explicitly past the scopes, as those rules do. Quantities are
 * whole bags as text and money 2 decimals as text, as the factory API sends.
 */
class OwnerHome
{
    /** The Factory reports page's own rule (the Overview card's too). */
    public static function factoryVisible(int $companyId): bool
    {
        return WaterFactoryAccess::enabledFor($companyId) && FactoryReports::canAccess();
    }

    /**
     * The closing report shows gate sales, loads and money, so whoever may
     * open it may see them; a company that switched gate sales off has none.
     */
    public static function gateVisible(int $companyId): bool
    {
        return WaterFactoryAccess::enabledFor($companyId)
            && ClosingReport::canAccess()
            && CompanySetting::forCompany($companyId)->uses('gate_sales');
    }

    /**
     * @return array{produced: array{today: string, yesterday: string}, uom: string, stock: string, held_batches: int}
     */
    public static function factory(int $companyId, Carbon $today, Carbon $yesterday): array
    {
        [$day, $before] = static::days($companyId, $today, $yesterday);

        return [
            'produced'     => ['today' => static::bags($day['figures']['produced']), 'yesterday' => static::bags($before['figures']['produced'])],
            'uom'          => 'bags',
            // Finished bags the floor should hold now: opening + produced - loaded.
            'stock'        => static::bags($day['figures']['expected']),
            'held_batches' => Lot::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('quality_state', LotQualityState::HELD)
                ->count(),
        ];
    }

    /**
     * @return array{sales: array{today: string, yesterday: string}, loads: array{today: string, yesterday: string}, waiting_invoice: int, money_held: string}
     */
    public static function gate(int $companyId, Carbon $today, Carbon $yesterday): array
    {
        [$day, $before] = static::days($companyId, $today, $yesterday);

        $sales = fn (array $report): string => static::money($report['sales_paid'] + $report['sales_credit']);

        return [
            'sales'           => ['today' => $sales($day), 'yesterday' => $sales($before)],
            'loads'           => ['today' => static::bags($day['loads_bags']), 'yesterday' => static::bags($before['loads_bags'])],
            // Every load still waiting, whatever its day: the Loads list badge.
            'waiting_invoice' => GateLoad::withoutGlobalScopes()->where('company_id', $companyId)->where('invoice_state', 'waiting')->count(),
            // Everything not yet handed over, whatever its day: the
            // collections list's total held.
            'money_held'      => static::money((float) GateCollection::withoutGlobalScopes()->where('company_id', $companyId)->where('state', 'held')->sum('amount')),
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected static function days(int $companyId, Carbon $today, Carbon $yesterday): array
    {
        $company = Company::query()->findOrFail($companyId);
        $reports = app(ClosingReports::class);

        return [$reports->day($company, $today), $reports->day($company, $yesterday)];
    }

    protected static function bags(float|int $quantity): string
    {
        return (string) (int) round((float) $quantity);
    }

    protected static function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }
}
