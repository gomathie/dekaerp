<?php

use Systems365\Inventory\Enums\DeliveryStep;
use Systems365\Inventory\Enums\ReceptionStep;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Logistics\Services\CompanyProvisioner as LogisticsProvisioner;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Manufacturing\Enums\BillOfMaterialConsumption;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\BillOfMaterialLine;
use Systems365\Manufacturing\Models\Warehouse;
use Systems365\PluginManager\Support\PluginAccess;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\CompanyProvisioner;
use Systems365\WaterFactory\Services\StarterCatalog;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/CompanyScopeHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/FilamentHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/SecurityHelper.php';
require_once __DIR__.'/../../../inventories/tests/Helpers/InventoryHelper.php';
require_once __DIR__.'/../../../manufacturing/tests/Helpers/ManufacturingHelper.php';

class WaterFactoryHelper
{
    public static function install(): void
    {
        TestBootstrapHelper::ensurePluginInstalled('accounts');
        TestBootstrapHelper::ensurePluginInstalled('water-factory');

        PluginAccess::flush();
        LogisticsAccess::flush();
        WaterFactoryAccess::flush();
    }

    public static function company(array $overrides = []): Company
    {
        return CompanyHelper::company($overrides);
    }

    /**
     * Logistics on (which also turns Fleet on), then the water factory
     * switch. Enable refuses a company whose Logistics is still off.
     */
    public static function enable(Company $company): Company
    {
        app(LogisticsProvisioner::class)->enable($company);
        app(CompanyProvisioner::class)->enable($company);

        WaterFactoryAccess::flush();

        return $company;
    }

    public static function disable(Company $company): Company
    {
        app(CompanyProvisioner::class)->disable($company);

        return $company;
    }

    /**
     * Starter products, a manufacturing warehouse, a BOM and component stock.
     *
     * @return array{company: Company, warehouse: Warehouse, sachet: Product, film: Product, packing: Product, label: Product, filmLot: Lot, bom: BillOfMaterial}
     */
    public static function factory(Company $company): array
    {
        FilamentHelper::actingAsCompanyUser($company, [
            'page_water_factory_setup',
            'create_water_factory_shift',
            'submit_water_factory_shift',
            'reverse_water_factory_shift',
            'view_any_water_factory_shift',
            'view_water_factory_shift',
            'update_water_factory_shift',
            'page_water_factory_batch_release',
            'release_inventory_lot',
        ]);

        $products = collect(app(StarterCatalog::class)->ensure($company))->keyBy('name');

        $warehouse = Warehouse::withoutGlobalScopes()->where('company_id', $company->id)->orderBy('id')->first();

        if (! $warehouse) {
            $created = \Systems365\Inventory\Models\Warehouse::factory()->create([
                'company_id' => $company->id,
                'sort'       => 1,
            ]);
            $created->update([
                'reception_steps' => ReceptionStep::ONE_STEP,
                'delivery_steps'  => DeliveryStep::ONE_STEP,
                'sort'            => 2,
            ]);
            $warehouse = Warehouse::withoutGlobalScopes()->find($created->id);
        }

        if (! $warehouse->manu_type_id) {
            $warehouse->syncManufacturingWarehouseConfiguration();
            $warehouse->refresh();
        }

        $sachet = $products[StarterCatalog::SACHET];
        $film = $products[StarterCatalog::FILM];
        $packing = $products[StarterCatalog::PACKING];
        $label = $products[StarterCatalog::LABEL];

        $bom = BillOfMaterial::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('product_id', $sachet->id)
            ->first();

        if (! $bom) {
            $bom = BillOfMaterial::query()->create([
                'product_id'  => $sachet->id,
                'uom_id'      => $sachet->uom_id,
                'quantity'    => 1,
                'consumption' => BillOfMaterialConsumption::FLEXIBLE,
                'company_id'  => $company->id,
            ]);

            foreach ([[$film, 1], [$packing, 1], [$label, 30]] as [$component, $qty]) {
                BillOfMaterialLine::query()->create([
                    'bill_of_material_id' => $bom->id,
                    'product_id'          => $component->id,
                    'uom_id'              => $component->uom_id,
                    'quantity'            => $qty,
                    'company_id'          => $company->id,
                ]);
            }
        }

        $filmLot = Lot::query()->create([
            'name'       => 'FILM-1',
            'product_id' => $film->id,
            'uom_id'     => $film->uom_id,
            'company_id' => $company->id,
        ]);

        static::stock($film, $warehouse->lot_stock_location_id, 50, $company->id, $filmLot->id);
        static::stock($packing, $warehouse->lot_stock_location_id, 50, $company->id);
        static::stock($label, $warehouse->lot_stock_location_id, 1500, $company->id);

        return [
            'company'    => $company,
            'warehouse'  => $warehouse,
            'sachet'     => $sachet,
            'film'       => $film,
            'packing'    => $packing,
            'label'      => $label,
            'filmLot'    => $filmLot,
            'bom'        => $bom,
        ];
    }

    public static function stock(Product $product, int $locationId, float $quantity, int $companyId, ?int $lotId = null): ProductQuantity
    {
        return ProductQuantity::query()->create([
            'product_id'        => $product->id,
            'location_id'       => $locationId,
            'lot_id'            => $lotId,
            'quantity'          => $quantity,
            'reserved_quantity' => 0,
            'incoming_at'       => now(),
            'company_id'        => $companyId,
        ]);
    }

    public static function draftShift(Company $company, array $ready, array $overrides = []): Shift
    {
        return Shift::query()->create(array_merge([
            'company_id'       => $company->id,
            'produced_on'      => now()->toDateString(),
            'shift_name'       => 'morning',
            'product_id'       => $ready['sachet']->id,
            'good_bags'        => 4,
            'rejected_sachets' => 6,
            'film_used_kg'     => 4,
            'film_lot_id'      => $ready['filmLot']->id,
            'packing_used'     => 4,
            'labels_used'      => 120,
            'state'            => 'draft',
        ], $overrides));
    }
}
