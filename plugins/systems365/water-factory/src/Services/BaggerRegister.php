<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\BaggerLine;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * The shift's bagger register and waste count (plan 13 GF-4, workflow §4).
 *
 * One line per bagger: finished = assigned - unused returned. The shift's
 * good bags are always the sum of its lines, and outer bags used are
 * finished + waste; the operator never types the total (A-GF-3: production
 * is booked once, from the register, through ShiftService::submit()).
 * Exchanged spoiled bags are information only; the waste count is used, so
 * a spoiled bag is never counted twice (workflow §4 and §10).
 *
 * A line is keyed by shift and bagger, so saving it again (a phone replay)
 * gives the same result. Every write repeats the module, company,
 * permission and part checks.
 */
class BaggerRegister
{
    public function saveLine(Shift $shift, int|string $baggerId, mixed $assigned, mixed $unusedReturned = 0, mixed $exchanged = null): BaggerLine
    {
        $this->guard($shift, 'bagger_register');

        $assigned = $this->wholeNumber($assigned, 'assigned', mayBeZero: false);
        $unusedReturned = $this->wholeNumber($unusedReturned ?? 0, 'unused_returned', mayBeZero: true);
        $exchanged = $exchanged === null || $exchanged === '' ? null : $this->wholeNumber($exchanged, 'exchanged', mayBeZero: true);

        // A bagger cannot hand back more bags than they were given.
        if ($unusedReturned > $assigned) {
            throw ValidationException::withMessages([
                'unused_returned' => __('water-factory::exceptions.unused-above-assigned'),
            ]);
        }

        return DB::transaction(function () use ($shift, $baggerId, $assigned, $unusedReturned, $exchanged): BaggerLine {
            $locked = $this->lockDraft($shift);

            // Only an active bagger of the shift's own company.
            $bagger = Bagger::withoutGlobalScopes()
                ->whereKey($baggerId)
                ->where('company_id', $locked->company_id)
                ->whereNull('deleted_at')
                ->first();

            if (! $bagger) {
                throw ValidationException::withMessages([
                    'bagger_id' => __('water-factory::exceptions.other-company'),
                ]);
            }

            $line = BaggerLine::withoutGlobalScopes()
                ->where('shift_id', $locked->id)
                ->where('bagger_id', $bagger->id)
                ->first() ?? new BaggerLine;

            $line->forceFill([
                'company_id'      => $locked->company_id,
                'shift_id'        => $locked->id,
                'bagger_id'       => $bagger->id,
                'assigned'        => $assigned,
                'unused_returned' => $unusedReturned,
                'finished'        => $assigned - $unusedReturned,
                'exchanged'       => $exchanged,
                'recorded_by_id'  => Auth::guard('web')->id(),
            ])->save();

            $this->recompute($locked);

            return $line->refresh();
        });
    }

    public function removeLine(Shift $shift, int|string $baggerId): void
    {
        $this->guard($shift, 'bagger_register');

        DB::transaction(function () use ($shift, $baggerId): void {
            $locked = $this->lockDraft($shift);

            BaggerLine::withoutGlobalScopes()
                ->where('shift_id', $locked->id)
                ->where('bagger_id', $baggerId)
                ->delete();

            $this->recompute($locked);
        });
    }

    /** The shift's spoiled outer bags, counted once by the operator. */
    public function setWaste(Shift $shift, mixed $waste): Shift
    {
        $setting = $this->guard($shift, null);

        // Waste is used by the register's bags-used figure and by the bag check.
        if (! $setting->uses('bagger_register') && ! $setting->uses('material_check')) {
            throw ValidationException::withMessages([
                'part' => __('water-factory::exceptions.part-off'),
            ]);
        }

        $waste = $this->wholeNumber($waste, 'packaging_waste', mayBeZero: true);

        return DB::transaction(function () use ($shift, $waste, $setting): Shift {
            $locked = $this->lockDraft($shift);
            $locked->forceFill(['packaging_waste' => $waste])->save();

            if ($setting->uses('bagger_register')) {
                $this->recompute($locked);
            }

            return $locked->refresh();
        });
    }

    /**
     * The screens warn when the exchanges add up to more than the waste
     * count: one of the two was counted wrong (plan 13 §6.2).
     */
    public function exchangesExceedWaste(Shift $shift): bool
    {
        $exchanged = (int) BaggerLine::withoutGlobalScopes()->where('shift_id', $shift->id)->sum('exchanged');

        return $exchanged > (float) $shift->packaging_waste;
    }

    /**
     * Keep the shift's totals in step with its lines: good bags are the sum
     * of finished, outer bags used are finished plus waste. Called inside
     * the shift's row lock, and again by ShiftService::submit().
     */
    public function recompute(Shift $locked): void
    {
        $finished = (int) BaggerLine::withoutGlobalScopes()->where('shift_id', $locked->id)->sum('finished');

        $locked->forceFill([
            'good_bags'    => $finished,
            'packing_used' => $finished + (float) $locked->packaging_waste,
        ])->save();
    }

    protected function lockDraft(Shift $shift): Shift
    {
        $locked = Shift::withoutGlobalScopes()->whereKey($shift->id)->lockForUpdate()->firstOrFail();

        // After submit the production is booked; the register is then closed.
        if ($locked->state !== ShiftState::DRAFT) {
            throw ValidationException::withMessages([
                'shift' => __('water-factory::exceptions.shift-not-draft'),
            ]);
        }

        return $locked;
    }

    protected function wholeNumber(mixed $value, string $field, bool $mayBeZero): int
    {
        if (! is_numeric($value) || (float) $value < 0 || floor((float) $value) != (float) $value
            || (! $mayBeZero && (float) $value == 0.0)) {
            throw ValidationException::withMessages([
                $field => __('water-factory::exceptions.whole-bags'),
            ]);
        }

        return (int) $value;
    }

    protected function guard(Shift $shift, ?string $part): CompanySetting
    {
        $companyId = (int) $shift->company_id;

        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $companyId);
        WaterFactoryAccess::ensureEnabled($companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        // The operator records for the baggers (D-GF-2): the shift's own update right.
        if (! $user instanceof User || ! $user->can('update_water_factory_shift')) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }

        $setting = CompanySetting::forCompany($companyId);

        if ($part !== null && ! $setting->uses($part)) {
            throw ValidationException::withMessages([
                'part' => __('water-factory::exceptions.part-off'),
            ]);
        }

        return $setting;
    }
}
