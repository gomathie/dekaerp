<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Account\Models\Product as AccountProduct;
use Systems365\Account\Services\WalkInCustomer;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Support\TruckDeliveries;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Which parts of the factory flow a company uses (plan 13 GF-1, D-GF-3).
 *
 * The only writer of the part switches and of the Production floor
 * location on water_factory_company_settings. Switching a part on prepares
 * what it needs (the floor location, the walk-in customer, the gate
 * product's invoicing); switching it off only hides it and never deletes
 * records, so a company can go back without losing history.
 */
class FlowSetup
{
    public const FLOOR_NAME = 'Production floor';

    /**
     * Fill the parts from a preset. Also sets the quality hold on the
     * starter sachet product: on for "standard" (plan 11), off for "gate",
     * because the factory loads all day and a held batch cannot be loaded
     * (D-GF-4). The hold stays a per-product switch after that.
     */
    public function applyPreset(Company $company, string $preset): CompanySetting
    {
        if (! array_key_exists($preset, CompanySetting::PRESETS)) {
            throw ValidationException::withMessages([
                'preset' => __('water-factory::exceptions.unknown-preset'),
            ]);
        }

        return DB::transaction(function () use ($company, $preset): CompanySetting {
            $parts = CompanySetting::PRESETS[$preset];

            // The gate set-up keeps own trucks only where Logistics can carry
            // them; a factory that delivers externally just loads at the gate.
            if ($preset === 'gate' && ! TruckDeliveries::availableFor($company->id)) {
                $parts['truck_deliveries'] = false;
            }

            $setting = $this->apply($company, $parts);

            $this->setQualityHold($company, $preset === 'standard');

            return $setting;
        });
    }

    /**
     * @param  array<string, mixed>  $parts  part => on/off; parts left out keep their value
     */
    public function apply(Company $company, array $parts): CompanySetting
    {
        $this->authorize($company);

        $unknown = array_diff(array_keys($parts), CompanySetting::PARTS);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'parts' => __('water-factory::exceptions.unknown-part'),
            ]);
        }

        return DB::transaction(function () use ($company, $parts): CompanySetting {
            $setting = CompanySetting::forCompany($company->id);
            $setting->company_id = $company->id;

            foreach ($parts as $part => $on) {
                $setting->setAttribute($part, (bool) $on);
            }

            // Trip loading and driver closeout run on Logistics trips.
            if ($setting->uses('truck_deliveries') && ! TruckDeliveries::availableFor($company->id)) {
                throw ValidationException::withMessages([
                    'parts' => __('water-factory::exceptions.needs-logistics'),
                ]);
            }

            // A factory has to sell its water somehow: with both off, no
            // screen would take a sale and stock would only pile up.
            if (! $setting->uses('gate_sales') && ! $setting->uses('truck_deliveries')) {
                throw ValidationException::withMessages([
                    'parts' => __('water-factory::exceptions.needs-a-sales-path'),
                ]);
            }

            // Security takes money for gate loads only (D-GF-7). Without the
            // gate there is nothing for a collection to belong to.
            if ($setting->uses('security_collections') && ! $setting->uses('gate_sales')) {
                throw ValidationException::withMessages([
                    'parts' => __('water-factory::exceptions.security-needs-gate'),
                ]);
            }

            if ($setting->uses('material_check')) {
                $floor = $this->floorLocation($company, $setting);
                $setting->production_floor_location_id = $floor->id;
                $this->activateInternalTransfers((int) $floor->warehouse_id);
            }

            $setting->save();

            if ($setting->uses('gate_sales')) {
                $this->prepareGate($company);
            }

            return $setting->refresh();
        });
    }

    /**
     * The same checks as SettingsService: the company's grant, a write into
     * a company the person belongs to, and the settings page permission.
     * Repeated here because Gate::before lets a Super Admin skip policies.
     */
    protected function authorize(Company $company): void
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $company->id);

        if (! app(CompanyContext::class)->mayWriteTo($company->id)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can('page_water_factory_manage_settings')) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }
    }

    /**
     * Film and bags issued to the operator wait here until the shift uses
     * them or they are returned (plan 13 §6.1). One per company, under the
     * company's first warehouse, the same warehouse ShiftService produces in.
     */
    protected function floorLocation(Company $company, CompanySetting $setting): Location
    {
        if ($setting->production_floor_location_id) {
            $existing = Location::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('company_id', $company->id)
                ->find($setting->production_floor_location_id);

            if ($existing instanceof Location) {
                return $existing;
            }
        }

        $warehouse = Warehouse::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->orderBy('id')
            ->first();

        if (! $warehouse instanceof Warehouse || ! $warehouse->view_location_id) {
            throw ValidationException::withMessages([
                'warehouse' => __('water-factory::exceptions.floor-needs-warehouse'),
            ]);
        }

        return Location::query()->create([
            'type'         => LocationType::INTERNAL,
            'name'         => self::FLOOR_NAME,
            'barcode'      => $warehouse->code.'FLOOR',
            'is_scrap'     => false,
            'is_replenish' => false,
            'parent_id'    => $warehouse->view_location_id,
            'warehouse_id' => $warehouse->id,
            'company_id'   => $company->id,
            'creator_id'   => Auth::guard('web')->id(),
        ]);
    }

    /**
     * Issue and return are internal transfers between the store and the
     * floor (MaterialCheck). Inventory archives a warehouse's "Internal
     * Transfers" type while storage locations are off, and a transfer of an
     * archived type cannot be confirmed (found in GF-3's tests). Only this
     * company's warehouse type is brought back; the global locations setting
     * and every other company stay as they were.
     */
    protected function activateInternalTransfers(int $warehouseId): void
    {
        $typeId = Warehouse::withoutGlobalScopes()->whereKey($warehouseId)->value('internal_type_id');

        $type = $typeId ? OperationType::withoutGlobalScopes()->whereKey($typeId)->first() : null;

        if ($type?->trashed()) {
            $type->restore();
        }
    }

    /**
     * Gate sales need the walk-in customer (D-GF-10, the direct sale's own
     * one, not a second) and the gate product invoiced on the ordered
     * quantity, so an invoice made before or after loading bills what the
     * order says (A-GF-1).
     */
    protected function prepareGate(Company $company): void
    {
        app(WalkInCustomer::class)->forCompany($company->id);

        $sachetId = $this->sachetId($company);

        if ($sachetId !== null) {
            AccountProduct::withoutGlobalScopes()
                ->whereKey($sachetId)
                ->first()
                ?->forceFill(['invoice_policy' => InvoicePolicy::ORDER->value])
                ->save();
        }
    }

    protected function setQualityHold(Company $company, bool $on): void
    {
        $sachetId = $this->sachetId($company);

        if ($sachetId !== null) {
            Product::withoutGlobalScopes()
                ->whereKey($sachetId)
                ->first()
                ?->forceFill(['requires_release' => $on])
                ->save();
        }
    }

    /** The starter sachet product of this company (StarterCatalog), if made. */
    protected function sachetId(Company $company): ?int
    {
        $id = Product::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $company->id)
            ->where('name', StarterCatalog::SACHET)
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
