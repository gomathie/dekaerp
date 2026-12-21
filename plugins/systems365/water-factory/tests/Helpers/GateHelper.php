<?php

use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Journal;
use Systems365\Account\Services\AccountingSetupService;
use Systems365\Inventory\Models\Lot;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Services\FlowSetup;
use Systems365\WaterFactory\Services\GateSales;

require_once __DIR__.'/WaterFactoryHelper.php';

/**
 * @return array<string, mixed>
 */
function gateFactory(float $onHand = 500): array
{
    $company = WaterFactoryHelper::enable(WaterFactoryHelper::company());
    $ready = WaterFactoryHelper::factory($company);
    app(AccountingSetupService::class)->setUp($company);
    $ready['sachet']->forceFill(['price' => 2.5])->save();

    FilamentHelper::actingAsCompanyUser($company, ['page_water_factory_manage_settings']);
    app(FlowSetup::class)->apply($company, ['gate_sales' => true]);

    $ready['oldLot'] = Lot::query()->create([
        'name' => 'B-OLD', 'product_id' => $ready['sachet']->id, 'uom_id' => $ready['sachet']->uom_id, 'company_id' => $company->id,
    ]);

    WaterFactoryHelper::stock($ready['sachet'], $ready['warehouse']->lot_stock_location_id, $onHand, $company->id, $ready['oldLot']->id);

    $ready['cash'] = Journal::withoutGlobalScopes()
        ->where('company_id', $company->id)
        ->where('type', JournalType::CASH)
        ->orderBy('id')
        ->value('id');

    expect($ready['cash'])->not->toBeNull();

    // A paid sale records the payment, so the cashier needs that right too.
    FilamentHelper::actingAsCompanyUser($company, [GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD, 'create_invoice_payment']);

    return $ready;
}

function gateSale(array $ready, int $quantity, array $data = [], string $key = 'sale-1'): GateSale
{
    return app(GateSales::class)->sell($ready['company'], array_merge([
        'product_id'           => $ready['sachet']->id,
        'quantity'             => $quantity,
        'driver_name'          => 'Kofi',
        'vehicle_registration' => 'GR 1234-24',
        'journal_id'           => $ready['cash'],
    ], $data), $key);
}
