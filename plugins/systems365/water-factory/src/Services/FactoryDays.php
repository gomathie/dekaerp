<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Models\Product;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\Shift;

/**
 * The factory day (plan 13 §6.6, scenario 8): opening + production - loads
 * = expected finished bags on the floor, against the floor count.
 *
 * The one rule for a day's figures and for closing it. Closing writes no
 * stock: each shift already booked its production and each load its
 * delivery, so a second booking here would count them twice. The count is
 * the next day's opening; a gap is a water difference the manager decides
 * (GF-9). Loads waiting for an invoice never block closing; they stay on
 * their own list (workflow §10).
 */
class FactoryDays
{
    public const PERMISSION_CLOSE = 'close_water_factory_factory::day';

    public const PART = 'day_close';

    /**
     * @return array{product_id: int|null, opening: float, produced: float, loaded_gate: float, loaded_trucks: float, expected: float, open_shifts: int, unclosed_before: bool}
     */
    public function figures(Company $company, Carbon|string $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $productId = $this->productId($company);

        $lastClosed = FactoryDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('business_date', '<', $date)
            ->orderByDesc('business_date')
            ->first(['business_date', 'floor_count']);

        $lastClosedDate = $lastClosed ? Carbon::parse($lastClosed->business_date)->toDateString() : null;
        $dayBefore = Carbon::parse($date)->subDay()->toDateString();

        // Opening is the last closed day's count plus what moved on the days
        // after it that nobody closed. Taking the count alone, a day left
        // open opened the next day at 0 and "expected on the floor" went
        // negative (Blue Springs, 2027-01-02).
        $carried = $lastClosedDate === $dayBefore
            ? ['produced' => 0.0, 'loaded_gate' => 0.0, 'loaded_trucks' => 0.0]
            : $this->movement($company, $productId, $lastClosedDate, $dayBefore);

        $carriedNet = $carried['produced'] - $carried['loaded_gate'] - $carried['loaded_trucks'];
        $opening = (float) ($lastClosed?->floor_count ?? 0) + $carriedNet;

        $today = $this->movement($company, $productId, $dayBefore, $date);

        $openShifts = Shift::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereDate('produced_on', $date)
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->where('state', ShiftState::DRAFT)
            ->count();

        return [
            'product_id'      => $productId,
            'opening'         => $opening,
            'produced'        => $today['produced'],
            'loaded_gate'     => $today['loaded_gate'],
            'loaded_trucks'   => $today['loaded_trucks'],
            'expected'        => $opening + $today['produced'] - $today['loaded_gate'] - $today['loaded_trucks'],
            'open_shifts'     => $openShifts,
            'unclosed_before' => ($carried['produced'] + $carried['loaded_gate'] + $carried['loaded_trucks']) > 0,
        ];
    }

    /**
     * Bags produced (submitted shifts) and loaded after $after (exclusive,
     * null for no lower bound) up to $until (inclusive).
     *
     * @return array{produced: float, loaded_gate: float, loaded_trucks: float}
     */
    protected function movement(Company $company, ?int $productId, ?string $after, string $until): array
    {
        $range = function ($query, string $column) use ($after, $until) {
            $query->whereDate($column, '<=', $until);

            if ($after !== null) {
                $query->whereDate($column, '>', $after);
            }

            return $query;
        };

        $produced = (float) $range(Shift::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->where('state', ShiftState::SUBMITTED), 'produced_on')
            ->sum('good_bags');

        $loadedGate = (float) $range(GateLoad::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->when($productId, fn ($query) => $query->where('product_id', $productId)), 'business_date')
            ->sum('quantity');

        $loadedTrucks = CompanySetting::forCompany($company->id)->uses('truck_deliveries') && $productId
            ? (float) $range(DB::table('logistics_stop_lines as line')
                ->join('logistics_trip_loads as trip_load', 'trip_load.trip_id', '=', 'line.trip_id')
                ->where('line.company_id', $company->id)
                ->where('trip_load.company_id', $company->id)
                ->where('line.product_id', $productId), 'trip_load.loaded_at')
                ->sum('line.loaded_qty')
            : 0.0;

        return ['produced' => $produced, 'loaded_gate' => $loadedGate, 'loaded_trucks' => $loadedTrucks];
    }

    /** Close the day once; a second close returns the stored day. */
    public function close(Company $company, Carbon|string $date, mixed $floorCount): FactoryDay
    {
        GateSales::guard($company->id, self::PERMISSION_CLOSE, self::PART);

        $date = Carbon::parse($date)->toDateString();

        if ($date > now()->toDateString()) {
            throw ValidationException::withMessages(['business_date' => __('water-factory::exceptions.day-in-future')]);
        }

        if (! is_numeric($floorCount) || (float) $floorCount < 0 || floor((float) $floorCount) != (float) $floorCount) {
            throw ValidationException::withMessages(['floor_count' => __('water-factory::exceptions.whole-bags')]);
        }

        return DB::transaction(function () use ($company, $date, $floorCount): FactoryDay {
            $existing = FactoryDay::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('business_date', $date)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $figures = $this->figures($company, $date);

            // An open shift's bags are not booked yet: the count would look short.
            if ($figures['open_shifts'] > 0) {
                throw ValidationException::withMessages(['business_date' => __('water-factory::exceptions.day-has-open-shift')]);
            }

            $variance = (float) $floorCount - $figures['expected'];

            $day = FactoryDay::query()->forceCreate([
                'company_id'    => $company->id,
                'business_date' => $date,
                'product_id'    => $figures['product_id'],
                'state'         => 'closed',
                'opening'       => $figures['opening'],
                'produced'      => $figures['produced'],
                'loaded_gate'   => $figures['loaded_gate'],
                'loaded_trucks' => $figures['loaded_trucks'],
                'expected'      => $figures['expected'],
                'floor_count'   => (float) $floorCount,
                'variance'      => $variance,
                'closed_by_id'  => Auth::guard('web')->id(),
                'closed_at'     => now(),
            ]);

            if (abs($variance) >= 0.5) {
                $difference = Difference::query()->forceCreate([
                    'company_id'  => $company->id,
                    'kind'        => $variance < 0 ? DifferenceKind::WATER_SHORT : DifferenceKind::WATER_OVER,
                    'source_type' => FactoryDay::class,
                    'source_id'   => $day->id,
                    'quantity'    => abs($variance),
                    'state'       => DifferenceState::OPEN,
                ]);

                $day->forceFill(['difference_id' => $difference->id])->save();
            }

            return $day->refresh();
        });
    }

    protected function productId(Company $company): ?int
    {
        $id = Product::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->where('name', StarterCatalog::SACHET)
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
