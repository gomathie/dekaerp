<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\QuickPayment;
use Systems365\Account\Services\WalkInCustomer;
use Systems365\Inventory\Models\Product;
use Systems365\Partner\Enums\AccountType;
use Systems365\Partner\Models\Partner;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Product\Enums\ProductType;
use Systems365\Product\Models\Product as PricedProduct;
use Systems365\Product\Services\PriceResolver;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Facades\SaleOrder as SaleOrderFacade;
use Systems365\Sale\Models\Order;
use Systems365\Sale\Services\Invoicer;
use Systems365\Sale\Services\OrderWorkflow;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\CreditCustomer;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * A sale at the gate with the office present (plan 13 §6.4 Route A, A-GF-1).
 *
 * One call makes a confirmed sales order (its delivery waits for the
 * loader), the invoice from that order, confirms it and records the payment
 * in full through QuickPayment's "paid now" path. A customer on the credit
 * list may be left unpaid instead (D-GF-11); a walk-in never. Nothing here
 * moves stock: GateLoading does, once, for what goes on the vehicle.
 *
 * Every rule of the normal paths is reused: prices from PriceResolver, the
 * order from OrderWorkflow, the invoice from Invoicer, payment rights from
 * QuickPayment. The same submission key returns the stored sale.
 */
class GateSales
{
    public const PERMISSION_SELL = 'create_water_factory_gate::sale';

    public const PERMISSION_LOAD = 'load_water_factory_gate::sale';

    /**
     * @param  array{customer_id?: int|string|null, product_id: int|string, quantity: mixed, gate_driver_id?: int|string|null, driver_name?: string|null, vehicle_registration?: string|null, on_credit?: bool, journal_id?: int|string|null}  $data
     */
    public function sell(Company $company, array $data, string $submissionKey): GateSale
    {
        static::guard($company->id, self::PERMISSION_SELL);

        return DB::transaction(function () use ($company, $data, $submissionKey): GateSale {
            $replay = GateSale::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('submission_key', $submissionKey)
                ->first();

            if ($replay) {
                return $replay;
            }

            $quantity = static::wholeBags($data['quantity'] ?? null);
            $product = $this->product($company->id, $data['product_id'] ?? null);
            // The buyer is normally the driver (owner, 2026-12-26, option 3):
            // a driver with no customer chosen becomes his own customer, so a
            // repeat buyer gets his own invoices, history and credit instead
            // of the shared walk-in contact.
            if (blank($data['customer_id'] ?? null) && (filled($data['gate_driver_id'] ?? null) || filled($data['driver']['name'] ?? $data['driver_name'] ?? null))) {
                $buyer = $this->driverAsCustomer($company->id, $data);
                $data['customer_id'] = $buyer['customer_id'];
                $data['gate_driver_id'] = $buyer['driver_id'];
            }

            $customer = $this->customer($company->id, $data['customer_id'] ?? null);

            // And the other way: a named customer with no driver given drives
            // himself, so the sale names him as its driver.
            if (blank($data['gate_driver_id'] ?? null) && blank($data['driver']['name'] ?? $data['driver_name'] ?? null)
                && $customer->reference !== WalkInCustomer::REFERENCE) {
                $data['driver_name'] = $customer->name;
                $data['driver_phone'] ??= $customer->phone;
            }
            $onCredit = (bool) ($data['on_credit'] ?? false);

            // Only chosen customers load before paying; a walk-in always pays.
            if ($onCredit && ! CreditCustomer::allows($company->id, $customer->id)) {
                throw ValidationException::withMessages([
                    'on_credit' => __('water-factory::exceptions.not-on-credit-list'),
                ]);
            }

            if (! $onCredit && blank($data['journal_id'] ?? null)) {
                throw ValidationException::withMessages([
                    'journal_id' => __('water-factory::exceptions.gate-needs-journal'),
                ]);
            }

            // Every gate sale names a known driver when one is given (D-GF-15).
            $driver = app(GateDrivers::class)->resolve(
                $company->id,
                $data['gate_driver_id'] ?? null,
                $data['driver']['name'] ?? $data['driver_name'] ?? null,
                $data['vehicle_registration'] ?? null,
                $customer->id,
                $data['driver']['phone'] ?? $data['driver_phone'] ?? null,
            );

            $price = $this->price($company, $product, $customer, $quantity);

            // A free bag makes an invoice with nothing owed, which cannot be
            // paid, and hides that the product price was never set.
            if ($price <= 0) {
                throw ValidationException::withMessages([
                    'product_id' => __('water-factory::exceptions.gate-no-price'),
                ]);
            }
            $order = $this->order($company, $customer, $product, $quantity, $price, $data);
            $invoice = app(Invoicer::class)->createInvoice($order);

            // An invoice with nothing on it cannot be paid or loaded against.
            // It happens when the product invoices delivered quantities, since
            // a gate sale is invoiced before loading (Sentry DEKAERP-33).
            if ((float) $invoice->amount_total <= 0) {
                throw ValidationException::withMessages([
                    'product_id' => __('water-factory::exceptions.gate-invoice-policy'),
                ]);
            }

            $invoice = $onCredit
                ? AccountFacade::confirmMove($invoice)
                : app(QuickPayment::class)->confirmAndPay($invoice, (int) $data['journal_id']);

            SaleOrderFacade::computeSaleOrder($order->refresh());

            return GateSale::query()->forceCreate([
                'company_id'           => $company->id,
                'customer_id'          => $customer->id,
                'gate_driver_id'       => $driver?->id,
                'driver_name'          => $driver?->name ?? static::text($data['driver_name'] ?? null, 255),
                'vehicle_registration' => GateDrivers::registration($data['vehicle_registration'] ?? null),
                'product_id'           => $product->id,
                'quantity'             => $quantity,
                'price_unit'           => $price,
                'on_credit'            => $onCredit,
                'sale_order_id'        => $order->id,
                'invoice_id'           => $invoice->id,
                'created_by_id'        => Auth::guard('web')->id(),
                'submission_key'       => $submissionKey,
            ]);
        });
    }

    /**
     * Price per bag and total before saving (plan 13 §8a `gate/quote`).
     *
     * @return array{price_unit: float, total: float, may_be_on_credit: bool}
     */
    public function quote(Company $company, int|string|null $customerId, int|string $productId, mixed $quantity): array
    {
        static::guard($company->id, self::PERMISSION_SELL);

        $quantity = static::wholeBags($quantity);
        $customer = $this->customer($company->id, $customerId);
        $price = $this->price($company, $this->product($company->id, $productId), $customer, $quantity);

        return [
            'price_unit'       => $price,
            'total'            => round($price * $quantity, 4),
            'may_be_on_credit' => CreditCustomer::allows($company->id, $customer->id),
        ];
    }

    /**
     * Module, company, permission and part, repeated in every call: the
     * super-admin Gate::before skips policies and a Livewire or API call
     * can be forged.
     */
    public static function guard(int $companyId, string $permission, string $part = 'gate_sales'): void
    {
        PluginEntitlement::assertForCompany(WaterFactoryAccess::PLUGIN, $companyId);
        WaterFactoryAccess::ensureEnabled($companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can($permission)) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }

        if (! CompanySetting::forCompany($companyId)->uses($part)) {
            throw ValidationException::withMessages([
                'part' => __('water-factory::exceptions.part-off'),
            ]);
        }
    }

    public static function wholeBags(mixed $value): int
    {
        if (! is_numeric($value) || (float) $value <= 0 || floor((float) $value) != (float) $value) {
            throw ValidationException::withMessages([
                'quantity' => __('water-factory::exceptions.whole-bags'),
            ]);
        }

        return (int) $value;
    }

    public static function text(mixed $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    /**
     * What can be sold at the gate: the company's own stocked goods that are
     * for sale. The list offered Logistics' service products (Freight,
     * Pickup, Storage) at Blue Springs (2027-01-02), which cannot be loaded
     * onto a truck. The one rule for the form and for product().
     */
    public static function sellableProducts(int $companyId): Builder
    {
        return Product::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->where('type', ProductType::GOODS)
            ->where('is_storable', true)
            ->where('enable_sales', true);
    }

    /** @internal Shared with GateLoading's load without invoice. */
    public function product(int $companyId, int|string|null $productId): Product
    {
        $exists = Product::withoutGlobalScopes()
            ->whereKey($productId)
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'product_id' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $product = static::sellableProducts($companyId)->whereKey($productId)->first();

        if (! $product) {
            throw ValidationException::withMessages([
                'product_id' => __('water-factory::exceptions.gate-not-goods'),
            ]);
        }

        return $product;
    }

    /**
     * The company's own or a shared customer; none means the company's
     * walk-in customer (D-GF-10, the direct sale's own, never a second).
     */
    /** @internal Shared with GateLoading's load without invoice. */
    /**
     * The driver of a sale with no customer chosen, as his own customer
     * contact (owner, 2026-12-26: the buyer is normally the driver). A driver
     * already linked to a real contact of this company keeps it; one linked
     * to nothing, or only to the walk-in contact, gets a contact of his own,
     * made once and remembered on the driver.
     *
     * @return array{customer_id: int, driver_id: int}
     */
    protected function driverAsCustomer(int $companyId, array $data): array
    {
        $driver = app(GateDrivers::class)->resolve(
            $companyId,
            $data['gate_driver_id'] ?? null,
            $data['driver']['name'] ?? $data['driver_name'] ?? null,
            $data['vehicle_registration'] ?? null,
            null,
            $data['driver']['phone'] ?? $data['driver_phone'] ?? null,
        );

        $linked = $driver->customer_id === null ? null : Partner::withoutGlobalScopes()
            ->whereKey($driver->customer_id)
            ->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->first();

        if ($linked && $linked->reference !== WalkInCustomer::REFERENCE) {
            return ['customer_id' => $linked->id, 'driver_id' => $driver->id];
        }

        $contact = Partner::query()->create([
            'name'         => $driver->name,
            'phone'        => $driver->phone,
            'account_type' => AccountType::INDIVIDUAL,
            'company_id'   => $companyId,
        ]);

        $driver->forceFill(['customer_id' => $contact->id])->save();

        return ['customer_id' => $contact->id, 'driver_id' => $driver->id];
    }

    public function customer(int $companyId, int|string|null $customerId): Partner
    {
        if (blank($customerId)) {
            return app(WalkInCustomer::class)->forCompany($companyId);
        }

        $customer = Partner::withoutGlobalScopes()
            ->whereKey($customerId)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->first();

        if (! $customer) {
            throw ValidationException::withMessages([
                'customer_id' => __('water-factory::exceptions.other-company'),
            ]);
        }

        return $customer;
    }

    /** @internal Shared with GateLoading's load without invoice. */
    public function price(Company $company, Product $product, Partner $customer, int $quantity): float
    {
        $priced = PricedProduct::withoutGlobalScopes()->findOrFail($product->id);

        return (float) app(PriceResolver::class)->resolve(
            $priced,
            $quantity,
            $product->uom_id,
            $company->id,
            (int) $company->currency_id,
            $customer->id,
        )->price;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    /** @internal Shared with GateLoading's load without invoice. */
    public function order(Company $company, Partner $customer, Product $product, int $quantity, float $price, array $data): Order
    {
        $userId = Auth::guard('web')->id();

        $order = app(CompanyContext::class)->runFor($company->id, fn (): Order => Order::query()->create([
            'company_id'       => $company->id,
            'partner_id'       => $customer->id,
            'currency_id'      => $company->currency_id,
            'user_id'          => $userId,
            'creator_id'       => $userId,
            'date_order'       => now(),
            'origin'           => __('water-factory::exceptions.gate-origin'),
            'client_order_ref' => static::text($data['vehicle_registration'] ?? null, 50),
            'state'            => OrderState::DRAFT,
        ]));

        $order->lines()->create([
            'sort'             => 0,
            'name'             => $product->name,
            'state'            => OrderState::DRAFT->value,
            'product_id'       => $product->id,
            'product_uom_id'   => $product->uom_id,
            'company_id'       => $company->id,
            'currency_id'      => $company->currency_id,
            'order_partner_id' => $customer->id,
            'salesman_id'      => $userId,
            'creator_id'       => $userId,
            'product_qty'      => $quantity,
            'product_uom_qty'  => $quantity,
            'price_unit'       => $price,
            'discount'         => 0,
            'customer_lead'    => 0,
        ]);

        $order = SaleOrderFacade::computeSaleOrder($order->refresh());

        // Confirming asks Inventory for the delivery the loader validates.
        return app(OrderWorkflow::class)->confirm($order);
    }

    /**
     * Make the invoice for a load done without one (plan 13 §6.4 Route B).
     * The invoice comes from the load's own order, so nothing moves in stock
     * again. Paid now into a journal, or on credit only for a customer on
     * the credit list. A second call returns the load as it is.
     */
    public function invoiceLoad(GateLoad $load, ?int $journalId, bool $onCredit): GateLoad
    {
        static::guard((int) $load->company_id, self::PERMISSION_SELL);

        return DB::transaction(function () use ($load, $journalId, $onCredit): GateLoad {
            $locked = GateLoad::withoutGlobalScopes()->whereKey($load->id)->lockForUpdate()->firstOrFail();

            if ($locked->invoice_id !== null) {
                return $locked;
            }

            if ($onCredit && ! CreditCustomer::allows((int) $locked->company_id, (int) $locked->customer_id)) {
                throw ValidationException::withMessages([
                    'on_credit' => __('water-factory::exceptions.not-on-credit-list'),
                ]);
            }

            // Money security took for this load (GF-7) stands in for paying
            // now: handed over, it pays the invoice from the customer's
            // credit; still held, the invoice waits for the handover.
            $collections = GateCollection::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->where('gate_load_id', $locked->id)
                ->pluck('state');
            $fromSecurity = ! $onCredit && blank($journalId) && $collections->isNotEmpty();

            if (! $onCredit && blank($journalId) && ! $fromSecurity) {
                throw ValidationException::withMessages([
                    'journal_id' => __('water-factory::exceptions.gate-needs-journal'),
                ]);
            }

            $order = Order::withoutGlobalScopes()->where('company_id', $locked->company_id)->findOrFail($locked->sale_order_id);
            $invoice = app(Invoicer::class)->createInvoice($order);

            if ($onCredit || $fromSecurity) {
                $invoice = AccountFacade::confirmMove($invoice);
            } else {
                $invoice = app(QuickPayment::class)->confirmAndPay($invoice, (int) $journalId);
            }

            if ($fromSecurity && $collections->contains('handed_over')) {
                QuickPayment::applyUnusedCustomerCredit($invoice->refresh());
            }

            SaleOrderFacade::computeSaleOrder($order->refresh());

            $locked->forceFill([
                'invoice_id'    => $invoice->id,
                'invoice_state' => 'linked',
                'payment_state' => match (true) {
                    $onCredit     => 'on_credit',
                    $fromSecurity => QuickPayment::openAmount($invoice->refresh()) < 0.005 ? 'paid' : 'with_security',
                    default       => 'paid',
                },
            ])->save();

            return $locked;
        });
    }

    /** @internal Used by GateLoading for a sale's invoice. */
    public static function invoiceOf(GateSale $sale): ?Move
    {
        return $sale->invoice_id ? Move::withoutGlobalScopes()->find($sale->invoice_id) : null;
    }
}
