<?php

namespace App\Support\Demo;

use Illuminate\Support\Facades\DB;
use Systems365\Account\Enums\JournalType;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Services\ProductStock;
use Systems365\Manufacturing\Enums\BillOfMaterialConsumption;
use Systems365\Manufacturing\Models\BillOfMaterial;
use Systems365\Manufacturing\Models\BillOfMaterialLine;
use Systems365\Manufacturing\Models\Warehouse;
use Systems365\WaterFactory\Models\Bagger;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Shift;
use Systems365\WaterFactory\Services\BaggerRegister;
use Systems365\WaterFactory\Services\FactoryDays;
use Systems365\WaterFactory\Services\GateSales;
use Systems365\WaterFactory\Services\MaterialCheck;
use Systems365\WaterFactory\Services\ShiftService;
use Systems365\WaterFactory\Services\StarterCatalog;
use Systems365\WaterFactory\Support\WaterFactoryAccess;
use Throwable;

/**
 * Sachet water factory: starter products and recipe, baggers, shifts
 * submitted through the bagger register and material check where the
 * company uses them, gate sales and a day close. Only for a company whose
 * Water factory switch is already on: the demo never turns it on.
 */
class DemoFactory
{
    protected DemoPopulator $demo;

    /** @var list<string> */
    protected array $notes = [];

    public function run(DemoPopulator $demo): string
    {
        $this->demo = $demo;
        $company = $demo->company();

        if (! $demo->installedPlugin('water-factory') || ! WaterFactoryAccess::enabledFor($company->id)) {
            return 'skipped: Water factory is not switched on for this company.';
        }

        if (Shift::withoutGlobalScopes()->where('company_id', $company->id)->where('submission_key', 'like', 'demo-shift-%')->exists()) {
            return 'skipped: factory history already there.';
        }

        $products = collect(app(StarterCatalog::class)->ensure($company))->keyBy('name');
        $sachet = $products[StarterCatalog::SACHET];
        $film = $products[StarterCatalog::FILM];
        $packing = $products[StarterCatalog::PACKING];
        $label = $products[StarterCatalog::LABEL];

        if ((float) $sachet->price <= 0) {
            $sachet->forceFill(['price' => 2.5])->save();
        }

        $warehouse = Warehouse::withoutGlobalScopes()->where('company_id', $company->id)->orderBy('id')->first()
            ?? throw new \RuntimeException('The company has no warehouse.');

        if (! $warehouse->manu_type_id) {
            $warehouse->syncManufacturingWarehouseConfiguration();
            $warehouse->refresh();
        }

        $this->recipe($sachet, $film, $packing, $label);

        $stock = app(ProductStock::class);
        $stock->setOnHand($packing, 5000);
        $stock->setOnHand($label, 20000);

        $baggers = collect(['Kwesi Annan', 'Adjoa Mensah', 'Fiifi Ofori', 'Akua Badu'])
            ->map(fn (string $name) => Bagger::withoutGlobalScopes()->where('company_id', $company->id)->where('name', $name)->first()
                ?? Bagger::query()->create(['name' => $name, 'company_id' => $company->id]));

        $setting = CompanySetting::forCompany($company->id);
        $shifts = 0;

        for ($i = 0; $i < 8; $i++) {
            $date = now()->subDays(160 - $i * 20)->toDateString();
            $filmLot = Lot::query()->create([
                'name' => sprintf('NS-FILM-%02d', $i + 1), 'product_id' => $film->id, 'uom_id' => $film->uom_id, 'company_id' => $company->id,
            ]);
            \Systems365\Inventory\Models\ProductQuantity::query()->create([
                'product_id' => $film->id, 'location_id' => $warehouse->lot_stock_location_id, 'lot_id' => $filmLot->id,
                'quantity' => 60, 'inventory_diff_quantity' => 60, 'company_id' => $company->id,
            ]);

            $shift = Shift::query()->create([
                'company_id'       => $company->id,
                'produced_on'      => $date,
                'shift_name'       => $i % 2 === 0 ? 'morning' : 'afternoon',
                'product_id'       => $sachet->id,
                'good_bags'        => 50,
                'rejected_sachets' => 8,
                'film_used_kg'     => 50,
                'film_lot_id'      => $filmLot->id,
                'packing_used'     => 50,
                'labels_used'      => 0,
                'state'            => 'draft',
            ]);

            if ($setting->uses('material_check')) {
                app(MaterialCheck::class)->issue($shift, [
                    ['product_id' => $packing->id, 'quantity' => 60],
                    ['product_id' => $film->id, 'lot_id' => $filmLot->id],
                ], 'demo-issue-'.$i);
            }

            if ($setting->uses('bagger_register')) {
                $register = app(BaggerRegister::class);
                $register->saveLine($shift, $baggers[$i % 4]->id, 30, 2);
                $register->saveLine($shift, $baggers[($i + 1) % 4]->id, 25, 0);
                $register->setWaste($shift, 2);
            }

            app(ShiftService::class)->submit($shift->refresh(), 'demo-shift-'.$i);
            $shifts++;
        }

        $this->savepoint('gate sales', fn () => $this->gateSales($sachet));
        $this->savepoint('day close', function () use ($company): void {
            $date = now()->subDays(20)->toDateString();
            $figures = app(FactoryDays::class)->figures($company, $date);
            app(FactoryDays::class)->close($company, $date, max(0, (int) $figures['expected']));
        });

        return trim("{$shifts} shifts submitted, 4 baggers. ".implode(' ', $this->notes));
    }

    protected function gateSales(\Systems365\Product\Models\Product $sachet): void
    {
        if (! CompanySetting::forCompany($this->demo->company()->id)->uses('gate_sales')) {
            $this->notes[] = 'Gate sales are off for this company.';

            return;
        }

        $cash = $this->demo->journal(JournalType::CASH)?->id;
        $drivers = ['Kofi Asamoah', 'Yaw Boadu', 'Kwaku Tetteh', 'Ebo Quansah', null];

        for ($i = 0; $i < 6; $i++) {
            app(GateSales::class)->sell($this->demo->company(), [
                'product_id'           => $sachet->id,
                'quantity'             => 40 + $i * 10,
                'driver_name'          => $drivers[$i % 5],
                'vehicle_registration' => sprintf('GR %04d-23', 1200 + $i),
                'journal_id'           => $cash,
            ], 'demo-gate-'.$i);
        }

        $this->notes[] = '6 gate sales.';
    }

    /** A part that a service refuses is left out and named; the rest stays. */
    protected function savepoint(string $label, \Closure $work): void
    {
        try {
            DB::transaction($work);
        } catch (Throwable $exception) {
            $this->notes[] = ucfirst($label).' skipped: '.\Illuminate\Support\Str::limit($exception->getMessage(), 160);
        }
    }

    protected function recipe($sachet, $film, $packing, $label): void
    {
        $company = $this->demo->company();

        if (BillOfMaterial::withoutGlobalScopes()->where('company_id', $company->id)->where('product_id', $sachet->id)->exists()) {
            return;
        }

        $bom = BillOfMaterial::query()->create([
            'product_id'  => $sachet->id,
            'uom_id'      => $sachet->uom_id,
            'quantity'    => 1,
            'consumption' => BillOfMaterialConsumption::FLEXIBLE,
            'company_id'  => $company->id,
        ]);

        foreach ([[$film, 1], [$packing, 1], [$label, 30]] as [$component, $quantity]) {
            BillOfMaterialLine::query()->create([
                'bill_of_material_id' => $bom->id,
                'product_id'          => $component->id,
                'uom_id'              => $component->uom_id,
                'quantity'            => $quantity,
                'company_id'          => $company->id,
            ]);
        }
    }
}
