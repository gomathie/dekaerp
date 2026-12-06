<?php

use Illuminate\Support\Facades\Auth;
use Systems365\Account\Enums\AmountType;
use Systems365\Account\Enums\TaxIncludeOverride;
use Systems365\Account\Enums\TypeTaxUse;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move as AccountMove;
use Systems365\Account\Models\Tax;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Product;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Facades\PurchaseOrder as PurchaseOrderFacade;
use Systems365\Purchase\Models\Order;
use Systems365\Purchase\Models\OrderLine;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\UOM;

class PurchaseHelper
{
    public static function company(): Company
    {
        return Company::query()->firstOrFail();
    }

    public static function actingAsAdmin(): User
    {
        $user = User::query()->firstOrFail();

        Auth::login($user);

        return $user;
    }

    public static function unitsUom(): UOM
    {
        return UOM::query()->where('name', 'Units')->firstOrFail();
    }

    public static function currency(): Currency
    {
        return Currency::query()->firstOrFail();
    }

    public static function partner(): Partner
    {
        return Partner::query()->first() ?? Partner::factory()->create();
    }

    public static function product(array $overrides = []): Product
    {
        $uom = static::unitsUom();

        return Product::factory()->create(array_merge([
            'is_storable' => true,
            'uom_id'      => $uom->id,
            'uom_po_id'   => $uom->id,
            'company_id'  => static::company()->id,
        ], $overrides));
    }

    public static function tax(
        float $amount = 10,
        AmountType $amountType = AmountType::PERCENT,
        TaxIncludeOverride $include = TaxIncludeOverride::TAX_EXCLUDED,
        bool $isBaseAffected = false,
        bool $includeBaseAmount = false,
        int $sort = 0,
    ): Tax {
        return Tax::factory()->create([
            'amount'                 => $amount,
            'amount_type'            => $amountType,
            'price_include_override' => $include,
            'type_tax_use'           => TypeTaxUse::PURCHASE,
            'is_base_affected'       => $isBaseAffected,
            'include_base_amount'    => $includeBaseAmount,
            'sort'                   => $sort,
            'company_id'             => static::company()->id,
        ]);
    }

    public static function order(array $overrides = []): Order
    {
        return Order::factory()->create(array_merge([
            'state'       => OrderState::DRAFT,
            'partner_id'  => static::partner()->id,
            'currency_id' => static::currency()->id,
            'company_id'  => static::company()->id,
        ], $overrides));
    }

    public static function line(Order $order, Product $product, float $qty, float $priceUnit, float $discount = 0, array $taxes = []): OrderLine
    {
        $line = OrderLine::factory()->create([
            'order_id'        => $order->id,
            'state'           => $order->state,
            'product_id'      => $product->id,
            'uom_id'          => $product->uom_id,
            'product_qty'     => $qty,
            'product_uom_qty' => $qty,
            'price_unit'      => $priceUnit,
            'discount'        => $discount,
            'partner_id'      => $order->partner_id,
            'currency_id'     => $order->currency_id,
            'company_id'      => static::company()->id,
        ]);

        if ($taxes) {
            $line->taxes()->attach(collect($taxes)->pluck('id')->all());
        }

        return $line->refresh();
    }

    public static function compute(Order $order): Order
    {
        return PurchaseOrderFacade::computePurchaseOrder($order->refresh());
    }

    public static function confirmedOrder(Warehouse $warehouse, Product $product, float $qty, float $price = 100): Order
    {
        $order = static::order(['operation_type_id' => $warehouse->in_type_id]);

        static::line($order, $product, $qty, $price);

        return PurchaseOrderFacade::confirmPurchaseOrder($order->refresh())->load('operations.moves', 'lines');
    }

    public static function confirm(Order $order): Order
    {
        return PurchaseOrderFacade::confirmPurchaseOrder($order->refresh());
    }

    public static function createBill(Order $order): AccountMove
    {
        PurchaseOrderFacade::createPurchaseOrderBill($order->refresh());

        return $order->refresh()->accountMoves()->orderByDesc('id')->firstOrFail();
    }

    public static function postBill(AccountMove $move): AccountMove
    {
        return AccountFacade::confirmMove($move->refresh());
    }

    public static function cancelBill(AccountMove $move): AccountMove
    {
        return AccountFacade::cancelMove($move->refresh(), 'Correction in a test');
    }

    public static function resetBillToDraft(AccountMove $move): AccountMove
    {
        return AccountFacade::resetToDraftMove($move->refresh(), 'Correction in a test');
    }

    public static function reverseBill(AccountMove $move): AccountMove
    {
        return AccountFacade::reverseMoves(collect([$move->refresh()]))->first();
    }

    public static function vendorReceipt(Order $order): ?Operation
    {
        return $order->operations()->get()
            ->first(fn (Operation $op) => $op->moves
                ->contains(fn ($move) => $move->sourceLocation?->type === LocationType::SUPPLIER));
    }

    public static function readyReceipt(Order $order): ?Operation
    {
        $order->load('operations.moves');

        return $order->operations
            ->first(fn (Operation $op) => ! in_array($op->state, [OperationState::DONE, OperationState::CANCELED])
                && $op->moves->contains(fn ($move) => ! in_array($move->state, [MoveState::DONE, MoveState::CANCELED, MoveState::DRAFT])));
    }

    public static function receiveNextLeg(Order $order): ?Operation
    {
        $leg = static::readyReceipt($order);

        if ($leg) {
            Inventory::completeTransfer($leg->refresh());
        }

        return $leg;
    }

    public static function receiveChain(Order $order): void
    {
        for ($i = 0; $i < 6; $i++) {
            if (! static::receiveNextLeg($order)) {
                break;
            }
        }
    }

    public static function partialReceive(Order $order, float $qty): ?Operation
    {
        $leg = static::readyReceipt($order);

        if (! $leg) {
            return null;
        }

        $leg->moves->first()->update(['quantity' => $qty]);

        Inventory::completeTransfer($leg->refresh());

        return $leg->refresh();
    }
}
