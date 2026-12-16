<?php

namespace Systems365\Logistics\Filament\Clusters\Reporting\Pages;

use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\FuelConsumption;
use Systems365\Logistics\Enums\ExpenseState;
use Systems365\Logistics\Models\Expense;
use Systems365\Logistics\Models\ShipmentCharge;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Services\FleetKpis;
use Systems365\Support\Filament\Actions\ExportTablePdfAction;
use Systems365\Support\Filament\Tables\PeriodFilter;

/**
 * Total cost of ownership per vehicle (Logistics plan §6b O5): fuel,
 * services, contracts, subcontracting and other costs for the period,
 * against the revenue of the shipments the vehicle carried, with km, cost
 * per km and CO2.
 *
 * What counts, the same rules as shipment profitability:
 *
 *  - costs are approved and billed expenses only; a draft is a claim, not
 *    a cost. Fuel and services arrive as expenses through
 *    BookVehicleCostAsExpense, contracts through ContractPoster, so nothing
 *    here reads Fleet's entries for money and nothing is counted twice;
 *  - revenue is the billable charges of shipments on the vehicle's trips
 *    that started in the period. A shipment carried by two vehicles counts
 *    for both: this is a per-vehicle view, not a ledger;
 *  - km comes from FleetKpis, the one place it is worked out (WP-25), and
 *    CO2 from FuelEntry::co2Kg() (O14), and litres per 100 km from
 *    Fleet's FuelConsumption, the one rule the Fuel log uses too.
 *
 * No currency conversion, as in shipment profitability: amounts are summed
 * as recorded, and the subheading says so.
 *
 * Every read goes through the company-scoped models; nothing lifts
 * CompanyScope. Behind view_financials as well as the page permission.
 */
class VehicleCosts extends ReportPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 7;

    protected static string $lang = 'logistics::vehicle-costs.report';

    /**
     * @var array{key: string, data: array<int, array<string, float|null>>}|null
     */
    protected ?array $computed = null;

    protected static function pagePermission(): string
    {
        return 'page_logistics_vehicle_costs';
    }

    protected static function requiresFinancials(): bool
    {
        return true;
    }

    /**
     * @return array<int, string>
     */
    public static function figures(): array
    {
        return ['fuel', 'services', 'contracts', 'subcontracting', 'other', 'total', 'revenue', 'km', 'cost_per_km', 'co2', 'consumption'];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function period(): array
    {
        $range = PeriodFilter::range($this->getTableFilterState('period'));

        $until = $range !== null ? CarbonImmutable::parse($range[1]->toDateString()) : CarbonImmutable::today();
        $from = $range !== null ? CarbonImmutable::parse($range[0]->toDateString()) : $until->subDays(29);

        return $from->greaterThan($until) ? [$until, $from] : [$from, $until];
    }

    /**
     * Every vehicle's figures for the period, worked out once per request.
     *
     * @return array<int, array<string, float|null>>
     */
    public function rows(): array
    {
        [$from, $until] = $this->period();
        $key = $from->toDateString().'|'.$until->toDateString();

        if ($this->computed === null || $this->computed['key'] !== $key) {
            $this->computed = ['key' => $key, 'data' => static::compute($from, $until)];
        }

        return $this->computed['data'];
    }

    /**
     * @return array<int, array<string, float|null>>
     */
    public static function compute(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $rows = [];
        $blank = fn (): array => ['fuel' => 0.0, 'services' => 0.0, 'contracts' => 0.0, 'subcontracting' => 0.0, 'other' => 0.0, 'revenue' => 0.0, 'co2' => 0.0];

        $expenses = Expense::query()
            ->with('category:id,code,is_subcontracting')
            ->whereNotNull('vehicle_id')
            ->whereIn('state', [ExpenseState::APPROVED->value, ExpenseState::BILLED->value])
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $until->toDateString())
            ->get(['id', 'vehicle_id', 'category_id', 'document_id', 'amount']);

        foreach ($expenses as $expense) {
            $rows[$expense->vehicle_id] ??= $blank();
            $rows[$expense->vehicle_id][static::bucket($expense)] += (float) $expense->amount;
        }

        $trips = Trip::query()
            ->whereNotNull('vehicle_id')
            ->whereBetween('actual_start_at', [$from->startOfDay(), $until->endOfDay()])
            ->with('shipments:id')
            ->get(['id', 'vehicle_id']);

        foreach ($trips->groupBy('vehicle_id') as $vehicleId => $vehicleTrips) {
            $shipmentIds = $vehicleTrips->flatMap(fn (Trip $trip) => $trip->shipments->modelKeys())->unique()->all();

            if ($shipmentIds === []) {
                continue;
            }

            $rows[$vehicleId] ??= $blank();
            $rows[$vehicleId]['revenue'] = (float) ShipmentCharge::query()
                ->whereIn('shipment_id', $shipmentIds)
                ->where('is_billable', true)
                ->sum('subtotal');
        }

        $fuel = FuelEntry::query()
            ->whereBetween('filled_at', [$from->startOfDay(), $until->endOfDay()])
            ->get(['id', 'vehicle_id', 'fuel_type', 'litres']);

        foreach ($fuel as $entry) {
            $rows[$entry->vehicle_id] ??= $blank();
            $rows[$entry->vehicle_id]['co2'] += $entry->co2Kg();
        }

        // Litres per 100 km from the fill-ups' own odometer readings; null
        // (shown as not measured) with fewer than two readings.
        foreach (app(FuelConsumption::class)->forPeriod($from, $until) as $vehicleId => $consumption) {
            $rows[$vehicleId] ??= $blank();
            $rows[$vehicleId]['consumption'] = $consumption;
        }

        $kpis = app(FleetKpis::class)->forPeriod($from, $until)['vehicles'] ?? [];

        foreach ($rows as $vehicleId => $row) {
            $total = $row['fuel'] + $row['services'] + $row['contracts'] + $row['subcontracting'] + $row['other'];
            $km = $kpis[$vehicleId]['km'] ?? null;

            $rows[$vehicleId]['total'] = $total;
            $rows[$vehicleId]['km'] = $km !== null ? (float) $km : null;
            // No km measured: no cost per km, never a division by a guess.
            $rows[$vehicleId]['cost_per_km'] = $km ? round($total / (float) $km, 2) : null;
        }

        return $rows;
    }

    /**
     * Which column an expense belongs to. A contract period is a contract
     * whatever its category; then fuel, repairs and subcontracting by the
     * category the cost was booked under.
     */
    protected static function bucket(Expense $expense): string
    {
        return match (true) {
            $expense->document_id !== null                   => 'contracts',
            $expense->category?->code === 'FUEL'             => 'fuel',
            $expense->category?->code === 'REPAIRS'          => 'services',
            (bool) $expense->category?->is_subcontracting    => 'subcontracting',
            default                                          => 'other',
        };
    }

    public function table(Table $table): Table
    {
        $columns = [
            TextColumn::make('registration_no')
                ->label(__(static::$lang.'.columns.vehicle'))
                ->description(fn (Vehicle $record): ?string => $record->name)
                ->searchable(['registration_no', 'name'])
                ->sortable(),
        ];

        foreach (static::figures() as $figure) {
            $columns[] = TextColumn::make('tco_'.$figure)
                ->label(__(static::$lang.'.columns.'.$figure))
                ->state(fn (Vehicle $record): string => static::format($figure, $this->rows()[$record->getKey()][$figure] ?? (in_array($figure, ['km', 'cost_per_km', 'consumption'], true) ? null : 0.0)))
                ->alignEnd()
                ->weight($figure === 'total' ? 'bold' : null)
                ->visibleFrom(in_array($figure, ['total', 'revenue', 'cost_per_km'], true) ? null : 'md');
        }

        return $this->onDemand($table
            ->query(fn (): Builder => Vehicle::query())
            ->columns($columns)
            ->filters([
                // The period sets the figures; every vehicle stays listed.
                PeriodFilter::make(null),

                SelectFilter::make('vehicleType')
                    ->label(__(static::$lang.'.filters.vehicle-type'))
                    ->relationship('vehicleType', 'name')
                    ->preload(),
            ])
            ->headerActions([
                ExportTablePdfAction::make(),
            ])
            ->defaultSort('registration_no'));
    }

    public static function format(string $figure, ?float $value): string
    {
        if ($value === null) {
            return __(static::$lang.'.not-measured');
        }

        return match ($figure) {
            'km'          => number_format($value, 1),
            'co2'         => number_format($value, 1).' kg',
            'consumption' => number_format($value, 1),
            default       => number_format($value, 2),
        };
    }
}
