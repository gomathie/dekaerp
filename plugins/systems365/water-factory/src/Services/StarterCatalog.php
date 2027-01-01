<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Services\CompanyCategoryProvisioner;
use Systems365\Support\Enums\UOMType;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * Starter products for a water factory (plan 11 WF-1).
 *
 * Creates the sachet bag, film in kg, packing bag and label once per
 * company. A second run finds the same names and adds nothing, so Setup
 * can be pressed twice without duplicating the catalogue.
 */
class StarterCatalog
{
    public const BAG_UOM = 'Bag';

    public const SACHET = 'Sachet water (bag)';

    public const FILM = 'Film (kg)';

    public const PACKING = 'Packing bag';

    public const LABEL = 'Label';

    /**
     * @return array<int, Product>
     */
    public function ensure(Company $company): array
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $company->id);
        WaterFactoryAccess::ensureEnabled($company->id);

        if (! app(CompanyContext::class)->mayWriteTo($company->id)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $this->enableLots($company);

        $units = UOM::query()->where('name', 'Units')->firstOrFail();
        $kg = UOM::query()->where('name', 'kg')->firstOrFail();
        $bag = $this->bagUnit($units);
        $categoryId = $this->categoryId($company);

        return [
            $this->product($company, self::SACHET, $bag, $categoryId, [
                'tracking'         => ProductTracking::LOT,
                // The quality hold follows the flow: the gate set-up sells
                // bags straight off the line, so a hold there would stop
                // every gate load (FlowSetup::setQualityHold does the same
                // for a sachet that already exists when the set-up changes).
                'requires_release' => ! CompanySetting::forCompany($company->id)->uses('gate_sales'),
                'enable_sales'     => true,
                // A gate sale is invoiced before it is loaded. Following a
                // company's "delivered quantities" default, the invoice came
                // out empty and the paid sale failed (Sentry DEKAERP-33).
                'invoice_policy'   => InvoicePolicy::ORDER->value,
            ]),
            $this->product($company, self::FILM, $kg, $categoryId, [
                'tracking'        => ProductTracking::LOT,
                'enable_purchase' => true,
            ]),
            $this->product($company, self::PACKING, $units, $categoryId, [
                'tracking'        => ProductTracking::QTY,
                'enable_purchase' => true,
            ]),
            $this->product($company, self::LABEL, $units, $categoryId, [
                'tracking'        => ProductTracking::QTY,
                'enable_purchase' => true,
            ]),
        ];
    }

    /**
     * The sachet and film are lot-tracked, but a company with Inventory's
     * "Lots & serial numbers" off never sees a lot field: opening stock of
     * film went in with no lot, and material issue then had no film roll to
     * hand out (Blue Springs, 2027-01-02). Switch it on for this company
     * only; settings are saved per company (CompanyAwareSettingsRepository).
     */
    protected function enableLots(Company $company): void
    {
        app(CompanyContext::class)->runFor($company->id, function (): void {
            $settings = app(TraceabilitySettings::class);
            $settings->refresh();

            if (! $settings->enable_lots_serial_numbers) {
                $settings->enable_lots_serial_numbers = true;
                $settings->save();
            }
        });
    }

    protected function bagUnit(UOM $units): UOM
    {
        $existing = UOM::query()->where('name', self::BAG_UOM)->where('category_id', $units->category_id)->first();

        if ($existing) {
            return $existing;
        }

        return UOM::query()->create([
            'type'        => UOMType::BIGGER,
            'name'        => self::BAG_UOM,
            'category_id' => $units->category_id,
            // Bigger units store 1/ratio. A bag of 30 sachets is 1/30.
            'factor'      => 1 / 30,
            'rounding'    => 0.01,
            'creator_id'  => Auth::id(),
        ]);
    }

    /**
     * The company's own root category. Products require a category, and
     * Logistics' provisioner asks the same CompanyCategoryProvisioner.
     */
    protected function categoryId(Company $company): int
    {
        $provisioner = app(CompanyCategoryProvisioner::class);

        $categoryId = $provisioner->defaultCategoryId($company->id);

        if ($categoryId !== null) {
            return $categoryId;
        }

        $provisioner->provision($company);

        return (int) $provisioner->defaultCategoryId($company->id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function product(Company $company, string $name, UOM $uom, int $categoryId, array $overrides): Product
    {
        $existing = Product::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('name', $name)
            ->first();

        if ($existing) {
            return $existing;
        }

        return Product::query()->create(array_merge([
            'type'            => ProductType::GOODS,
            'name'            => $name,
            'is_storable'     => true,
            'uom_id'          => $uom->id,
            'uom_po_id'       => $uom->id,
            'category_id'     => $categoryId,
            'company_id'      => $company->id,
            'enable_sales'    => false,
            'enable_purchase' => false,
        ], $overrides));
    }
}
