<?php

namespace Systems365\Inventory\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Models\Company;

/**
 * A company that has Inventory gets one warehouse, "Head office" (code HQ),
 * user decision 2026-12-04 (option C).
 *
 * Creating a warehouse is what creates a company's stock locations and its
 * Receipts, Deliveries and Internal transfer operations; without one a company
 * with Inventory could neither receive nor deliver (HiTrace had 20 stocked
 * products and no operation at all).
 *
 * Only a company with none: one that already has a warehouse, or had one and
 * deleted it (soft delete), is left alone, because that was its choice.
 * Safe to call again. Writes run under whoever is acting, so a read-only
 * company's refusal reaches the caller.
 */
class CompanyWarehouseProvisioner
{
    public const NAME = 'Head office';

    public const CODE = 'HQ';

    /**
     * @return bool Whether a warehouse was created.
     */
    public function provision(Company $company): bool
    {
        if (! config('app.inventory_auto_warehouse', true) || ! Schema::hasTable('inventories_warehouses')) {
            return false;
        }

        $companyId = (int) $company->getKey();

        if (! PluginEntitlement::enabledForCompany('inventories', $companyId)) {
            return false;
        }

        if (Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->exists()) {
            return false;
        }

        return DB::transaction(function () use ($company, $companyId): bool {
            // Its scrap and adjustment locations, which the warehouse's
            // routes point at; idempotent.
            app(CompanyLocationProvisioner::class)->provision($company);

            Warehouse::withoutGlobalScopes()->create([
                'name'               => self::NAME,
                'code'               => self::CODE,
                'company_id'         => $companyId,
                'partner_address_id' => $company->partner_id,
                'creator_id'         => $company->creator_id,
                'reception_steps'    => ReceptionStep::ONE_STEP,
                'delivery_steps'     => DeliveryStep::ONE_STEP,
            ]);

            return true;
        });
    }
}
