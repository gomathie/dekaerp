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
     * @return array{product_id: int|null, opening: float, produced: float, loaded_gate: float, loaded_trucks: float, expected: float, open_shifts: int}
     */
    public function figures(Company $company, Carbon|string $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $productId = $this->productId($company);

        // Yesterday's (or the last closed day's) count, not a computed figure.
        $opening = (float) FactoryDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('business_date', '<', $date)
            ->orderByDesc('business_date')
            ->value('floor_count');

        $shifts = Shift::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereDate('produced_on', $date)
            ->when($productId, fn ($query) => $query->where('product_id', $productId));

        $produced = (float) (clone $shifts)->where('state', ShiftState::SUBMITTED)->sum('good_bags');
        $openShifts = (clone $shifts)->where('state', ShiftState::DRAFT)->count();

        $loadedGate = (float) GateLoad::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereDate('business_date', $date)
            ->when($productId, fn ($query) => $query->where('product_id', $productId))
            ->sum('quantity');

        $loadedTrucks = CompanySetting::forCompany($company->id)->uses('truck_deliveries') && $productId
            ? (float) DB::table('logistics_stop_lines as line')
                ->join('logistics_trip_loads as trip_load', 'trip_load.trip_id', '=', 'line.trip_id')
                ->where('line.company_id', $company->id)
                ->where('trip_load.company_id', $company->id)
                ->where('line.product_id', $productId)
                ->whereDate('trip_load.loaded_at', $date)
                ->sum('line.loaded_qty')
            : 0.0;

        return [
            'product_id'    => $productId,
            'opening'       => $opening,
            'produced'      => $produced,
            'loaded_gate'   => $loadedGate,
            'loaded_trucks' => $loadedTrucks,
            'expected'      => $opening + $produced - $loadedGate - $loadedTrucks,
            'open_shifts'   => $openShifts,
        ];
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
