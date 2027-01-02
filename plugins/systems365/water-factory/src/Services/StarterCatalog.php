<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\InvoicePolicy;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Models\Product;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Manufacturing\Enums\BillOfMaterialConsumption;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\BillOfMaterialLine;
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
 * company, with the sachet's recipe and any prices Setup was given. A second run finds the same names and adds nothing, so Setup
 * can be pressed twice without duplicating the catalogue.
 */
class StarterCatalog
{
    public const BAG_UOM = 'Bag';

    public const SACHET = 'Sachet water (bag)';

    public const FILM = 'Film (kg)';

    public const PACKING = 'Packing bag';

    public const LABEL = 'Label';

    /** Per bag of 30 sachets, used when Setup is given no figure. */
    public const DEFAULT_FILM_KG_PER_BAG = 0.1;

    public const DEFAULT_LABELS_PER_BAG = 1;

    public const DEFAULT_PACKING_PER_BAG = 1;

    /**
     * @param  array{sachet_price?: float|int|string|null, film_cost?: float|int|string|null, packing_cost?: float|int|string|null, label_cost?: float|int|string|null, film_kg_per_bag?: float|int|string|null, packing_per_bag?: float|int|string|null, labels_per_bag?: float|int|string|null}  $setup
     * @return array<int, Product>
     */
    public function ensure(Company $company, array $setup = []): array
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

        $products = [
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

        [$sachet, $film, $packing, $label] = $products;

        $this->price($sachet, 'price', $setup['sachet_price'] ?? null);
        $this->price($film, 'cost', $setup['film_cost'] ?? null);
        $this->price($packing, 'cost', $setup['packing_cost'] ?? null);
        $this->price($label, 'cost', $setup['label_cost'] ?? null);

        $this->billOfMaterials($company, $sachet, [
            [$film, $this->perBag($setup['film_kg_per_bag'] ?? null, self::DEFAULT_FILM_KG_PER_BAG)],
            [$packing, $this->perBag($setup['packing_per_bag'] ?? null, self::DEFAULT_PACKING_PER_BAG)],
            [$label, $this->perBag($setup['labels_per_bag'] ?? null, self::DEFAULT_LABELS_PER_BAG)],
        ]);

        return $products;
    }

    /**
     * A figure from Setup fills a price that is still empty; a price the
     * company already set is never overwritten by pressing Setup again.
     * Without a price the first gate sale was refused, and a shift could not
     * be costed (Blue Springs, 2027-01-02).
     */
    protected function price(Product $product, string $column, mixed $value): void
    {
        if (! is_numeric($value) || (float) $value < 0 || (float) $product->{$column} > 0) {
            return;
        }

        $product->forceFill([$column => (float) $value])->save();
    }

    protected function perBag(mixed $value, float $default): float
    {
        return is_numeric($value) && (float) $value > 0 ? (float) $value : $default;
    }

    /**
     * The sachet's recipe, once: a shift is refused without one
     * (`needs-bom`), and Blue Springs had to build it by hand. An existing
     * recipe is the company's own and is left as it is.
     *
     * @param  list<array{0: Product, 1: float}>  $components
     */
    protected function billOfMaterials(Company $company, Product $sachet, array $components): void
    {
        $exists = BillOfMaterial::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('product_id', $sachet->id)
            ->exists();

        if ($exists) {
            return;
        }

        app(CompanyContext::class)->runFor($company->id, function () use ($company, $sachet, $components): void {
            $bom = BillOfMaterial::query()->create([
                'product_id'  => $sachet->id,
                'uom_id'      => $sachet->uom_id,
                'quantity'    => 1,
                'consumption' => BillOfMaterialConsumption::FLEXIBLE,
                'company_id'  => $company->id,
            ]);

            foreach ($components as [$component, $quantity]) {
                BillOfMaterialLine::query()->create([
                    'bill_of_material_id' => $bom->id,
                    'product_id'          => $component->id,
                    'uom_id'              => $component->uom_id,
                    'quantity'            => $quantity,
                    'company_id'          => $company->id,
                ]);
            }
        });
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
