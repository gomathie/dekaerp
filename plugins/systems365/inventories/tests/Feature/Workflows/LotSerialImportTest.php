<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource\Exports\LotSerialTemplateExport;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Receipt;
use Systems365\Inventory\Services\LotSerialImporter;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../../../support/tests/Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/InventoryHelper.php';

beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('inventories');

    InventoryHelper::actingAsAdmin();
    $this->warehouse = InventoryHelper::warehouse();
});

function confirmedTrackedReceipt($warehouse, $product, float $quantity): array
{
    InventoryHelper::trackLots($warehouse->inType, create: true, existing: true);

    $operation = InventoryHelper::receipt($warehouse, [[$product, $quantity]]);
    Inventory::confirmTransfer($operation);

    return [
        Receipt::query()->findOrFail($operation->getKey()),
        $operation->refresh()->moves->first(),
    ];
}

it('imports pasted lots, keeps supplier expiry dates, and reports over receipt while leaving the receipt open', function () {
    $product = InventoryHelper::lotTrackedProduct([
        'use_expiration_date' => true,
        'expiration_time'     => 30,
    ]);
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 2);

    $result = app(LotSerialImporter::class)->import(
        $receipt,
        $move->getKey(),
        "number\tquantity\texpiration_date\nLOT-001\t3\t2027-02-15",
    );

    $lot = Lot::query()->where('product_id', $product->getKey())->where('name', 'LOT-001')->firstOrFail();

    expect($lot->expiration_date->toDateString())->toBe('2027-02-15')
        ->and((float) $move->refresh()->lines()->where('lot_id', $lot->getKey())->sum('qty'))->toBe(3.0)
        ->and($result['over'])->toBe(1.0)
        ->and(Receipt::query()->findOrFail($receipt->getKey())->state)->not->toBe(OperationState::DONE);
});

it('uses the product expiration period when a lot row has no supplier date', function () {
    $product = InventoryHelper::lotTrackedProduct([
        'use_expiration_date' => true,
        'expiration_time'     => 45,
    ]);
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 1);

    app(LotSerialImporter::class)->import($receipt, $move->getKey(), "LOT-DEFAULT\t1");

    $lot = Lot::query()->where('product_id', $product->getKey())->where('name', 'LOT-DEFAULT')->firstOrFail();

    expect($lot->expiration_date->toDateString())->toBe(now()->addDays(45)->toDateString());
});

it('appends serials without changing numbered rows already on the receipt', function () {
    $product = InventoryHelper::serialTrackedProduct();
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 3);
    $importer = app(LotSerialImporter::class);

    $importer->import($receipt, $move->getKey(), 'SN-001');
    $importer->import($receipt, $move->getKey(), 'SN-002');

    expect($move->refresh()->lines()->whereHas('lot', fn ($query) => $query->whereIn('name', ['SN-001', 'SN-002']))->count())->toBe(2)
        ->and($move->lines()->where('lot_name', 'SN-001')->count())->toBe(1);
});

it('imports a CSV file using the same columns as pasted rows', function () {
    $product = InventoryHelper::lotTrackedProduct();
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 2);
    $path = tempnam(sys_get_temp_dir(), 'inventory-i11-');

    File::put($path, "number,quantity,expiration_date\nLOT-CSV,2,\n");

    try {
        $result = app(LotSerialImporter::class)->import($receipt, $move->getKey(), filePath: $path);
    } finally {
        File::delete($path);
    }

    expect($result['imported'])->toBe(1)
        ->and($move->refresh()->lines()->where('lot_name', 'LOT-CSV')->exists())->toBeTrue();

    $xlsxPath = tempnam(sys_get_temp_dir(), 'inventory-i11-xlsx-');
    File::put($xlsxPath, Excel::raw(new LotSerialTemplateExport, ExcelFormat::XLSX));

    try {
        app(LotSerialImporter::class)->import($receipt, $move->getKey(), filePath: $xlsxPath);
    } finally {
        File::delete($xlsxPath);
    }

    expect($move->refresh()->lines()->where('lot_name', 'LOT-001')->exists())->toBeTrue();
});

it('rejects a bad row before creating any lot or receipt line', function () {
    $product = InventoryHelper::lotTrackedProduct();
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 2);

    try {
        app(LotSerialImporter::class)->import(
            $receipt,
            $move->getKey(),
            "LOT-GOOD\t1\nLOT-BAD\t1\t2027-02-30",
        );

        test()->fail('The invalid expiration date should be refused.');
    } catch (ValidationException $exception) {
        expect($exception->getMessage())->toContain('Invalid expiration date')
            ->and($exception->getMessage())->toContain('row 2');
    }

    expect(Lot::query()->where('product_id', $product->getKey())->count())->toBe(0)
        ->and($move->refresh()->lines()->whereNotNull('lot_id')->count())->toBe(0);
});

it('refuses duplicate, stocked, non-unit, formula, and untracked serial imports', function () {
    $product = InventoryHelper::serialTrackedProduct();
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 4);
    $importer = app(LotSerialImporter::class);
    $line = $move->name;

    $assertRefusal = function (callable $attempt, string $message): void {
        try {
            $attempt();
            test()->fail('The import should have been refused.');
        } catch (ValidationException $exception) {
            expect($exception->getMessage())->toContain($message);
        }
    };

    $assertRefusal(
        fn () => $importer->import($receipt, $move->getKey(), "SN-UNIT\t2"),
        'must have quantity 1',
    );
    $assertRefusal(
        fn () => $importer->import($receipt, $move->getKey(), "SN-DUP\nSN-DUP"),
        'Duplicate number for '.$line,
    );
    $assertRefusal(
        fn () => $importer->import($receipt, $move->getKey(), '=1+1'),
        'Formula values are not allowed',
    );

    $stockedLot = Lot::create([
        'name'       => 'SN-STOCK',
        'product_id' => $product->getKey(),
        'company_id' => $receipt->company_id,
    ]);
    InventoryHelper::stockUp($product, $this->warehouse->lotStockLocation, 1, $stockedLot->getKey());

    $assertRefusal(
        fn () => $importer->import($receipt, $move->getKey(), 'SN-STOCK'),
        'is already in stock',
    );

    $importer->import($receipt, $move->getKey(), 'SN-EXIST');
    $assertRefusal(
        fn () => $importer->import($receipt, $move->getKey(), 'SN-EXIST'),
        'already on this receipt',
    );

    $untrackedProduct = InventoryHelper::product();
    [$untrackedReceipt, $untrackedMove] = confirmedTrackedReceipt($this->warehouse, $untrackedProduct, 1);
    $assertRefusal(
        fn () => $importer->import($untrackedReceipt, $untrackedMove->getKey(), 'UNTRACKED-001'),
        'does not use lot or serial tracking',
    );

    expect($move->refresh()->lines()->where('lot_name', 'SN-EXIST')->count())->toBe(1);
});

it('refuses cancelled receipts, receipts outside the active company, and updates without permission', function () {
    $product = InventoryHelper::lotTrackedProduct();
    [$receipt, $move] = confirmedTrackedReceipt($this->warehouse, $product, 1);
    $importer = app(LotSerialImporter::class);

    $receipt->forceFill(['state' => OperationState::CANCELED])->saveQuietly();

    try {
        $importer->import($receipt, $move->getKey(), 'LOT-CLOSED');
        test()->fail('A cancelled receipt should be refused.');
    } catch (ValidationException $exception) {
        expect($exception->getMessage())->toContain('Receipt '.$receipt->name.' is closed');
    }

    $otherCompany = Company::factory()->create();
    Receipt::withoutGlobalScopes()->whereKey($receipt->getKey())->update(['company_id' => $otherCompany->getKey()]);

    try {
        $importer->import($receipt->refresh(), $move->getKey(), 'LOT-CROSS-COMPANY');
        test()->fail('A receipt outside the active company should be refused.');
    } catch (ValidationException $exception) {
        expect($exception->getMessage())->toContain('outside the active company');
    }

    InventoryHelper::actingAsAdmin();
    Receipt::withoutGlobalScopes()->whereKey($receipt->getKey())->update(['company_id' => $this->warehouse->company_id]);
    $receipt = Receipt::withoutGlobalScopes()->findOrFail($receipt->getKey());
    $receipt->forceFill(['state' => OperationState::ASSIGNED])->saveQuietly();
    $user = User::factory()->create();
    $user->allowedCompanies()->syncWithoutDetaching([$receipt->company_id]);
    Auth::login($user);

    try {
        $importer->import($receipt, $move->getKey(), 'LOT-NO-PERMISSION');
        test()->fail('A user without receipt update permission should be refused.');
    } catch (ValidationException $exception) {
        expect($exception->getMessage())->toContain('not allowed to update receipt');
    }
});
