<?php

namespace Systems365\Logistics\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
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
use Systems365\Account\Services\DriverCollections;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState as InventoryMoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move as InventoryMove;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Logistics\Exceptions\StopLinkUnavailable;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Models\VanSaleLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Models\Product;
use Systems365\Product\Services\PriceResolver;
use Systems365\Support\Services\CompanyContext;

/**
 * Van sales from a truck location (plan 11 WF-9). The invoice is made
 * through the same PriceResolver as every other sale. The delivery leaves
 * the truck, not the warehouse. A client id is replay-safe.
 */
class VanSaleService
{
    public function issue(Trip $trip): string
    {
        LogisticsAccess::ensureEnabled((int) $trip->company_id);

        $user = Auth::guard('web')->user();

        // Membership first: a role is true for every company id, and the
        // super-admin Gate::before skips policies (review 2026-12-16).
        if (! $user
            || ! app(CompanyContext::class)->mayWriteTo((int) $trip->company_id)
            || ! $this->mayIssue($user)) {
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

    /**
     * One 404 for every refusal (unknown, expired, revoked, module off), as
     * the stop link: a reason would tell a caller whether a token exists.
     */
    public function resolve(string $token): VanSaleLink
    {
        $link = VanSaleLink::withoutGlobalScopes()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $link?->isUsable() || ! LogisticsAccess::enabledFor((int) $link->company_id)) {
            throw StopLinkUnavailable::make();
        }

        return $link;
    }

    /**
     * Customers the page may offer: the link's company's own contacts (or
     * shared ones), never addresses or deleted contacts. Not filtered on
     * customer_rank: a contact becomes a ranked customer only once
     * invoiced, so a first sale from the truck would be impossible.
     *
     * @return Collection<int, string>
     */
    public function customersFor(VanSaleLink $link): Collection
    {
        $companyId = (int) $link->company_id;

        return Partner::withoutGlobalScopes()
            ->where(function ($query) use ($companyId): void {
                $query->where('company_id', $companyId)->orWhereNull('company_id');
            })
            ->where('account_type', '!=', \Systems365\Partner\Enums\AccountType::ADDRESS)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->limit(200)
            ->pluck('name', 'id');
    }

    /**
     * Run as the link's issuer in the link's company, only while that issuer
     * is active, still a member of the company and still allowed to issue
     * van-sale links. Any refusal is the same 404 as an unknown token.
     */
    public function asCheckedIssuer(VanSaleLink $link, callable $callback): mixed
    {
        return app(StopLinkService::class)->asIssuer($link, function () use ($link, $callback): mixed {
            $issuer = Auth::guard('web')->user();

            if (! $issuer || ! $issuer->is_active || ! $this->mayIssue($issuer)
                || ! app(CompanyContext::class)->mayWriteTo((int) $link->company_id)) {
                throw StopLinkUnavailable::make();
            }

            return $callback();
        });
    }

    protected function mayIssue(Authenticatable $user): bool
    {
        return $user->can('dispatch_logistics_trip') || $user->can('update_logistics_trip');
    }

    /**
     * @param  list<array{product_id: int, quantity: float}>  $lines
     */
    public function sell(VanSaleLink $link, int $customerId, array $lines, string $clientId, ?string $momoReference = null): array
    {
        // The sale runs as the dispatcher who issued the link, in the link's
        // company, exactly as a stop link does. Before, it ran as whoever was
        // signed in on the browser (another company's staff got a
        // cross-company refusal, a guest no company at all), and a
        // deactivated or demoted issuer's link kept posting invoices (review
        // 2026-12-16). The issuer's permission is re-checked on every sale.
        return $this->asCheckedIssuer($link, function () use ($link, $customerId, $lines, $clientId, $momoReference): array {
            return app(OfflineCapture::class)->accept(
                (int) $link->company_id,
                $clientId,
                'van_sale',
                ['customer_id' => $customerId, 'lines' => $lines, 'momo_reference' => $momoReference],
                fn (): array   => $this->writeSale($link, $customerId, $lines, $momoReference),
            );
        });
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
            ->where('account_type', '!=', \Systems365\Partner\Enums\AccountType::ADDRESS)
            ->whereNull('deleted_at')
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' => __('logistics::loading.errors.other-company'),
            ]);
        }

        return DB::transaction(function () use ($trip, $customer, $lines, $companyId, $momoReference): array {
            // Reserve on the truck first and refuse a short truck before any
            // invoice exists: invoicing first billed the full quantity while
            // the delivery shipped only what was reserved (review 2026-12-16).
            $delivery = $this->reserveOnTruck($trip, $customer, $lines, $companyId);
            $invoice = $this->invoice($trip, $customer, $lines, $companyId);
            $delivery->forceFill(['origin' => $invoice->name])->save();
            $delivery = InventoryFacade::completeTransfer($delivery->refresh(), true);
            $paymentId = null;

            // A typed Mobile Money reference stays pending. This path never
            // verifies a payment (plan 10 MA-D6, D-WF-7).
            if (filled($momoReference)) {
                $paymentId = app(DriverCollections::class)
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
    protected function reserveOnTruck(Trip $trip, Partner $customer, array $lines, int $companyId): Operation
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
            'partner_id'              => $customer->id,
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

        foreach (InventoryMove::withoutGlobalScopes()->where('operation_id', $operation->id)->get() as $move) {
            if ((float) $move->quantity + 0.0001 < (float) $move->product_uom_qty) {
                throw ValidationException::withMessages([
                    'quantity' => __('logistics::loading.errors.not-on-truck'),
                ]);
            }
        }

        return $operation;
    }
}
