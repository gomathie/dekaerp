<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\LotQualityDecision;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Scrap;
use Systems365\Inventory\Services\LotQuality;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\QcResult;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Batch release (plan 11 WF-5). LotQuality remains the only writer of the
 * lot state. Checklist values are stored on the decision and as child rows.
 * The maker may release (D-WF-5); the list flags when maker and releaser
 * are the same person.
 */
class BatchReleaseService
{
    /**
     * @param  array<string, array{result?: string, passed?: bool}>  $checks
     */
    public function release(Lot $lot, array $checks, ?string $reason = null): Lot
    {
        $this->guard($lot);
        $this->assertChecksPass($lot, $checks);

        return DB::transaction(function () use ($lot, $checks, $reason): Lot {
            $released = app(LotQuality::class)->release($lot, $reason, $checks);
            $this->storeResults($released, $checks);

            return $released;
        });
    }

    /**
     * @param  array<string, array{result?: string, passed?: bool}>  $checks
     */
    public function reject(Lot $lot, array $checks, string $reason): Lot
    {
        $this->guard($lot);

        if (blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => __('water-factory::exceptions.reason-required'),
            ]);
        }

        return DB::transaction(function () use ($lot, $checks, $reason): Lot {
            $rejected = app(LotQuality::class)->reject($lot, $reason, $checks);
            $this->storeResults($rejected, $checks);
            $this->scrapRemaining($rejected);

            return $rejected->refresh();
        });
    }

    public function holdAgain(Lot $lot, string $reason): Lot
    {
        $this->guard($lot);

        return app(LotQuality::class)->holdAgain($lot, $reason);
    }

    public function releasedByMaker(Lot $lot): bool
    {
        $decision = LotQualityDecision::withoutGlobalScopes()
            ->where('lot_id', $lot->id)
            ->where('state', LotQualityState::RELEASED)
            ->latest('id')
            ->first();

        return $decision !== null
            && $decision->maker_id
            && (int) $decision->maker_id === (int) $decision->decided_by_id;
    }

    /**
     * @param  array<string, array{result?: string, passed?: bool}>  $checks
     */
    protected function assertChecksPass(Lot $lot, array $checks): void
    {
        $required = CompanySetting::forCompany((int) $lot->company_id)->checklistItems();

        foreach ($required as $key) {
            if (! ($checks[$key]['passed'] ?? false)) {
                throw ValidationException::withMessages([
                    'checks' => __('water-factory::exceptions.checks-required'),
                ]);
            }
        }
    }

    /**
     * @param  array<string, array{result?: string, passed?: bool}>  $checks
     */
    protected function storeResults(Lot $lot, array $checks): void
    {
        $decision = LotQualityDecision::withoutGlobalScopes()
            ->where('lot_id', $lot->id)
            ->latest('id')
            ->first();

        if (! $decision) {
            return;
        }

        foreach ($checks as $key => $row) {
            QcResult::query()->create([
                'lot_id'      => $lot->id,
                'decision_id' => $decision->id,
                'check_key'   => (string) $key,
                'result'      => $row['result'] ?? null,
                'passed'      => (bool) ($row['passed'] ?? false),
            ]);
        }
    }

    protected function scrapRemaining(Lot $lot): void
    {
        $scrapLocation = Location::withoutGlobalScopes()
            ->where('company_id', $lot->company_id)
            ->where('is_scrap', true)
            ->first();

        if (! $scrapLocation) {
            throw ValidationException::withMessages([
                'lot' => __('water-factory::exceptions.needs-scrap'),
            ]);
        }

        $quants = ProductQuantity::withoutGlobalScopes()
            ->where('lot_id', $lot->id)
            ->where('quantity', '>', 0)
            ->whereHas('location', fn ($query) => $query->where('type', LocationType::INTERNAL)->where('is_scrap', false))
            ->get();

        foreach ($quants as $quant) {
            $scrap = Scrap::query()->create([
                'product_id'              => $lot->product_id,
                'uom_id'                  => $lot->uom_id,
                'lot_id'                  => $lot->id,
                'qty'                     => $quant->quantity,
                'source_location_id'      => $quant->location_id,
                'destination_location_id' => $scrapLocation->id,
                'company_id'              => $lot->company_id,
            ]);

            if (! $scrap->validate()) {
                throw ValidationException::withMessages([
                    'lot' => __('water-factory::exceptions.scrap-failed'),
                ]);
            }
        }
    }

    protected function guard(Lot $lot): void
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, (int) $lot->company_id);
        WaterFactoryAccess::ensureEnabled((int) $lot->company_id);

        if (! app(CompanyContext::class)->mayWriteTo((int) $lot->company_id)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can(LotQuality::PERMISSION_RELEASE)) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }
    }
}
