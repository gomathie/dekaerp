<?php

namespace Systems365\Logistics\Filament\Clusters\Reporting\Pages;

use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Services\FleetKpis;
use Systems365\Support\Filament\Actions\ExportTablePdfAction;

/**
 * Fleet utilisation (WP-25): availability, utilisation, load factor, empty
 * running, productive time and on time, one row per active vehicle, with the
 * fleet total above the table.
 *
 * Every figure comes from FleetKpis, the one place the formulas live, and
 * shows its source under it ("not measured" where the data is missing,
 * never 0). The period filter chooses the figures, not the vehicles; with no
 * dates it is the last 30 days. Runs on demand like every report.
 *
 * The export is the PDF of what the screen shows. A queued Excel export
 * would compute the figures in a worker with another company context, so
 * it is not offered.
 */
class FleetUtilisation extends ReportPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 6;

    protected static string $lang = 'logistics::reports.fleet-utilisation';

    protected string $view = 'logistics::filament.pages.fleet-utilisation';

    /**
     * @var array{key: string, data: array<string, mixed>}|null
     */
    protected ?array $computed = null;

    protected static function pagePermission(): string
    {
        return 'page_logistics_fleet_utilisation';
    }

    /**
     * The figures for the period in the filters, worked out once per request.
     *
     * @return array<string, mixed>
     */
    public function kpis(): array
    {
        [$from, $until] = $this->period();
        $key = $from->toDateString().'|'.$until->toDateString();

        if ($this->computed === null || $this->computed['key'] !== $key) {
            $this->computed = [
                'key'  => $key,
                'data' => app(FleetKpis::class)->forPeriod($from, $until),
            ];
        }

        return $this->computed['data'];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function period(): array
    {
        $state = $this->getTableFilterState('period') ?? [];

        $until = filled($state['until'] ?? null) ? CarbonImmutable::parse($state['until']) : CarbonImmutable::today();
        $from = filled($state['from'] ?? null) ? CarbonImmutable::parse($state['from']) : $until->subDays(29);

        // A reversed range would give empty figures that look like an idle
        // fleet: read it the way it was meant.
        return $from->greaterThan($until) ? [$until, $from] : [$from, $until];
    }

    /**
     * The fleet totals, for the view and the PDF.
     *
     * @return array<string, array{label: string, value: string, source: string}>
     */
    public function fleetSummary(): array
    {
        $fleet = $this->kpis()['fleet'];
        $summary = [];

        foreach (static::figures() as $figure) {
            $summary[$figure] = [
                'label'  => __(static::$lang.'.columns.'.$figure),
                'value'  => static::format($figure, $fleet[static::field($figure)] ?? null),
                'source' => static::source($figure, $fleet),
            ];
        }

        return $summary;
    }

    /**
     * The fleet total, printed after the vehicles in the PDF.
     *
     * @return array<int, array<string, mixed>>
     */
    public function extraPdfTables(): array
    {
        if (! $this->reportShown) {
            return [];
        }

        $summary = $this->fleetSummary();

        return [[
            'heading' => __(static::$lang.'.fleet-total'),
            'columns' => array_map(fn (array $item): array => ['label' => $item['label'], 'end' => true], array_values($summary)),
            'rows'    => [
                ['kind' => 'row', 'cells' => array_map(fn (array $item): string => $item['value'], array_values($summary))],
                ['kind' => 'row', 'cells' => array_map(fn (array $item): string => $item['source'], array_values($summary))],
            ],
            'total' => null,
        ]];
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
            $columns[] = TextColumn::make('kpi_'.$figure)
                ->label(__(static::$lang.'.columns.'.$figure))
                ->state(fn (Vehicle $record): string => static::format($figure, $this->row($record)[static::field($figure)] ?? null))
                ->description(fn (Vehicle $record): string => static::source($figure, $this->row($record)))
                ->alignEnd()
                ->visibleFrom(in_array($figure, ['availability', 'utilisation', 'on_time'], true) ? null : 'md');
        }

        return $this->onDemand($table
            ->query(fn (): Builder => Vehicle::query()->where('is_active', true))
            ->columns($columns)
            ->filters([
                Filter::make('period')
                    ->schema(DateRange::components(static::$lang))
                    // The period sets the figures; every active vehicle stays
                    // listed, so an idle one shows as idle rather than vanishing.
                    ->query(fn (Builder $query): Builder => $query)
                    ->indicateUsing(fn (array $data): ?string => DateRange::indicator($data, static::$lang)),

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

    /**
     * The figures, in column order.
     *
     * @return array<int, string>
     */
    public static function figures(): array
    {
        return ['availability', 'utilisation', 'load_factor', 'empty_running', 'productive_time', 'on_time', 'trips', 'km'];
    }

    /**
     * The FleetKpis key behind a figure.
     */
    protected static function field(string $figure): string
    {
        return $figure === 'on_time' ? 'on_time_rate' : $figure;
    }

    public static function format(string $figure, mixed $value): string
    {
        if ($value === null) {
            return __(static::$lang.'.not-measured');
        }

        return match ($figure) {
            'trips' => number_format((int) $value),
            'km'    => number_format((float) $value, 1),
            default => number_format((float) $value, 1).' %',
        };
    }

    /**
     * Where a figure comes from, shown under it (WP-25: every figure says
     * whether it is measured, estimated, or not measured).
     *
     * @param  array<string, mixed>  $row
     */
    public static function source(string $figure, array $row): string
    {
        $lang = static::$lang.'.sources.';

        if ($figure !== 'trips' && ($row[static::field($figure)] ?? null) === null) {
            return __($lang.'none');
        }

        return match ($figure) {
            'availability'    => __($lang.'availability'),
            'utilisation'     => __($lang.'utilisation', ['deployed' => $row['deployed_days'] ?? 0, 'available' => $row['available_days'] ?? 0]),
            'load_factor'     => __($lang.'load-factor'),
            'empty_running'   => __($lang.'empty-running'),
            'productive_time' => __($lang.'productive-time'),
            'on_time'         => __($lang.'on-time', ['count' => ($row['on_time'] ?? 0) + ($row['late'] ?? 0)]),
            'trips'           => __($lang.'trips'),
            'km'              => ($row['unmeasured_trips'] ?? 0) > 0
                ? __($lang.'km-partly', ['count' => $row['unmeasured_trips']])
                : __($lang.'km'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function row(Vehicle $vehicle): array
    {
        return $this->kpis()['vehicles'][$vehicle->getKey()] ?? [];
    }
}
