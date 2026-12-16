<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Models\Partner;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState as InventoryMoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Models\VanSaleLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Product;
use Systems365\Product\Services\PriceResolver;
use Systems365\Support\Services\CompanyContext;

/**
 * Van sales from a truck location (plan 13 WF-9). The invoice is made
 * through the same PriceResolver as every other sale. The delivery leaves
 * the truck, not the warehouse. A client id is replay-safe.
 */
class VanSaleService
{
    public function issue(Trip $trip): string
    {
        LogisticsAccess::ensureEnabled((int) $trip->company_id);

        $user = Auth::user();

        if (! $user?->can('dispatch_logistics_trip') && ! $user?->can('update_logistics_trip')) {
            throw ValidationException::withMessages([
                'permission' => __('logistics::loading.errors.not-allowed'),
            ]);
        }

        $token = Str::random(64);

        VanSaleLink::withoutGlobalScopes()
            ->where('trip_id', $trip->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        VanSaleLink::query()->create([
            'token_hash'    => hash('sha256', $token),
            'expires_at'    => now()->addHours(16),
            'trip_id'       => $trip->id,
            'created_by_id' => $user->id,
            'company_id'    => $trip->company_id,
        ]);

        return $token;
    }

    public function resolve(string $token): VanSaleLink
    {
        $link = VanSaleLink::withoutGlobalScopes()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $link?->isUsable() || ! LogisticsAccess::enabledFor((int) $link->company_id)) {
            throw ValidationException::withMessages([
                'token' => __('logistics::loading.errors.link-unavailable'),
            ]);
        }

        return $link;
    }

    /**
     * @param  list<array{product_id: int, quantity: float}>  $lines
     */
    public function sell(VanSaleLink $link, int $customerId, array $lines, string $clientId, ?string $momoReference = null): array
    {
        return app(OfflineCapture::class)->accept(
            (int) $link->company_id,
            $clientId,
            'van_sale',
            ['customer_id' => $customerId, 'lines' => $lines, 'momo_reference' => $momoReference],
            fn (): array => $this->writeSale($link, $customerId, $lines, $momoReference),
        );
    }

    /**
     * @param  list<array{product_id: int, quantity: float}>  $lines
     * @return array<string, mixed>
     */
    protected function writeSale(VanSaleLink $link, int $customerId, array $lines, ?string $momoReference = null): array
    {
        $trip = Trip::withoutGlobalScopes()->findOrFail($link->trip_id);
        $companyId = (int) $trip->company_id;

        PluginEntitlement::assertForCompany('sales', $companyId);
        PluginEntitlement::assertForCompany('accounts', $companyId);
        PluginEntitlement::assertForCompany('inventories', $companyId);

        $customer = Partner::withoutGlobalScopes()
            ->whereKey($customerId)
            ->where(function ($query) use ($companyId): void {
                $query->where('company_id', $companyId)->orWhereNull('company_id');
            })
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' => __('logistics::loading.errors.other-company'),
            ]);
        }

        return DB::transaction(function () use ($trip, $customer, $lines, $companyId): array {
            $invoice = $this->invoice($trip, $customer, $lines, $companyId);
            $delivery = $this->deliverFromTruck($trip, $invoice, $lines, $companyId);
            $paymentId = null;

            // A typed Mobile Money reference stays pending. This path never
            // verifies a payment (plan 12 MA-D6, D-WF-7).
            if (filled($momoReference)) {
                $paymentId = app(\Systems365\Account\Services\DriverCollections::class)
                    ->collectPendingMomo($invoice, (float) $invoice->amount_total, $momoReference, 'van-'.$invoice->id)
                    ->id;
            }

            return [
                'invoice_id'  => $invoice->id,
                'delivery_id' => $delivery->id,
                'amount'      => (float) $invoice->amount_total,
                'payment_id'  => $paymentId,
            ];
        });
    }

    /**
     * @param  list<array{product_id: int, quantity: float}>  $lines
     */
    protected function invoice(Trip $trip, Partner $customer, array $lines, int $companyId): Move
    {
        $journal = Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', JournalType::SALE)
            ->orderBy('id')
            ->first();

        if (! $journal) {
            throw ValidationException::withMessages([
                'journal' => __('logistics::loading.errors.no-sale-journal'),
            ]);
        }

        $invoice = Move::query()->create([
            'move_type'        => MoveType::OUT_INVOICE,
            'state'            => MoveState::DRAFT,
            'journal_id'       => $journal->id,
            'partner_id'       => $customer->id,
            'currency_id'      => $journal->currency_id ?: $trip->company?->currency_id,
            'company_id'       => $companyId,
            'invoice_date'     => now()->toDateString(),
            'invoice_date_due' => now()->toDateString(),
            'date'             => now()->toDateString(),
        ]);

        foreach ($lines as $line) {
            $product = Product::withoutGlobalScopes()
                ->whereKey($line['product_id'])
                ->where('company_id', $companyId)
                ->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    'product_id' => __('logistics::loading.errors.other-company'),
                ]);
            }

            $price = app(PriceResolver::class)->resolve(
                $product,
                (float) $line['quantity'],
                $product->uom_id,
                $companyId,
                (int) $invoice->currency_id,
                $customer->id,
            );

            MoveLine::query()->create([
                'move_id'      => $invoice->id,
                'journal_id'   => $journal->id,
                'company_id'   => $companyId,
                'currency_id'  => $invoice->currency_id,
                'partner_id'   => $customer->id,
                'product_id'   => $product->id,
                'uom_id'       => $product->uom_id,
                'name'         => $product->name,
                'display_type' => DisplayType::PRODUCT,
                'quantity'     => $line['quantity'],
                'price_unit'   => $price->price,
                'date'         => $invoice->date,
            ]);
        }

        return AccountFacade::confirmMove(AccountFacade::computeAccountMove($invoice->refresh()));
    }

    /**
     * @param  list<array{product_id: int, quantity: float}>  $lines
     */
    protected function deliverFromTruck(Trip $trip, Move $invoice, array $lines, int $companyId): Operation
    {
        $vehicle = Vehicle::withoutGlobalScopes()->find($trip->vehicle_id);
        $warehouse = Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->first();

        if (! $vehicle || ! $warehouse) {
            throw ValidationException::withMessages([
                'vehicle' => __('logistics::loading.errors.truck-location'),
            ]);
        }

        $truck = app(VehicleStock::class)->locationFor($vehicle, $warehouse);
        // Seeded Customers is shared (company_id null). Filtering only by
        // the trip company left van sales with no destination and the
        // truck-location error, even when Inventory already delivers there.
        $customerLocation = Location::withoutGlobalScopes()
            ->where('type', LocationType::CUSTOMER)
            ->where(function ($query) use ($companyId): void {
                $query->where('company_id', $companyId)->orWhereNull('company_id');
            })
            ->orderByRaw('company_id is null')
            ->first();

        if (! $customerLocation) {
            throw ValidationException::withMessages([
                'location' => __('logistics::loading.errors.truck-location'),
            ]);
        }

        $operation = Operation::query()->create([
            'operation_type_id'       => $warehouse->out_type_id,
            'source_location_id'      => $truck->id,
            'destination_location_id' => $customerLocation->id,
            'state'                   => OperationState::DRAFT,
            'move_type'               => 'direct',
            'scheduled_at'            => now(),
            'partner_id'              => $invoice->partner_id,
            'origin'                  => $invoice->name,
            'company_id'              => $companyId,
        ]);

        foreach ($lines as $line) {
            $product = Product::withoutGlobalScopes()->find($line['product_id']);
            InventoryMove::query()->create([
                'name'                    => $product->name,
                'state'                   => InventoryMoveState::DRAFT,
                'product_id'              => $product->id,
                'uom_id'                  => $product->uom_id,
                'product_uom_qty'         => $line['quantity'],
                'operation_id'            => $operation->id,
                'operation_type_id'       => $warehouse->out_type_id,
                'source_location_id'      => $truck->id,
                'destination_location_id' => $customerLocation->id,
                'company_id'              => $companyId,
            ]);
        }

        $operation = InventoryFacade::confirmTransfer($operation);
        $operation = InventoryFacade::reserveTransfer($operation);

        return InventoryFacade::completeTransfer($operation, true);
    }
}
