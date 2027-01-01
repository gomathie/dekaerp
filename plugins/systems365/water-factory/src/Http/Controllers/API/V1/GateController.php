<?php

namespace Systems365\WaterFactory\Http\Controllers\API\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Subgroup;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Models\Journal;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\IdempotentWrites;
use Systems365\WaterFactory\Models\GateLoad;
use Systems365\WaterFactory\Models\GateSale;
use Systems365\WaterFactory\Services\GateCollections;
use Systems365\WaterFactory\Services\GateDrivers;
use Systems365\WaterFactory\Services\GateLoading;
use Systems365\WaterFactory\Services\GateSales;
use Systems365\WaterFactory\Services\StarterCatalog;

/**
 * Gate sales and loads from the phone (plan 13 GF-11, §8a names agreed with
 * the app agent). Every write goes through the same service as the web
 * (A-GF-6), which repeats module, company, permission and part; the
 * `Idempotency-Key` is the service's own submission key and the shared
 * `IdempotentWrites` claim, so a double tap writes once.
 */
#[Group('Water Factory API Management')]
#[Subgroup('Gate', 'Gate sales and loads')]
#[Authenticated]
class GateController extends Controller
{
    #[Endpoint('Gate form options', 'Products sold at the gate and the cash or bank journals money may go to.')]
    public function formOptions(Request $request): JsonResponse
    {
        // The load screen needs the products too, and a loader holds only
        // the load right (app agent, 2026-12-22).
        return $this->inFactory($request, [GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD], function (int $companyId): JsonResponse {
            $products = Product::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('company_id', $companyId)
                ->where('name', StarterCatalog::SACHET)
                ->get(['id', 'name']);

            $journals = Journal::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereIn('type', [JournalType::CASH, JournalType::BANK])
                ->orderBy('id')
                ->get(['id', 'name', 'type']);

            return response()->json(['data' => [
                'products' => $products->map(fn ($product): array => ['id' => $product->id, 'name' => $product->name])->values(),
                'journals' => $journals->map(fn (Journal $journal): array => [
                    'id' => $journal->id, 'name' => $journal->name, 'type' => $journal->type?->value ?? $journal->type,
                ])->values(),
            ]]);
        });
    }

    #[Endpoint('Find a customer', 'Three letters or more of the name; the company\'s own customers and shared ones only.')]
    public function customers(Request $request): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_SELL, function (int $companyId) use ($request): JsonResponse {
            $term = trim((string) $request->input('filter.search', ''));

            if (mb_strlen($term) < 3) {
                return response()->json(['data' => []]);
            }

            // Bound and escaped: a typed % or _ is a letter, not a wildcard.
            $like = '%'.addcslashes(mb_substr($term, 0, 100), '\\%_').'%';

            $rows = Partner::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
                ->where('name', 'ilike', $like)
                ->orderBy('name')
                ->limit(20)
                ->get(['id', 'name', 'phone']);

            return response()->json(['data' => $rows->map(fn (Partner $partner): array => [
                'id' => $partner->id, 'name' => $partner->name, 'phone' => $partner->phone,
            ])->values()]);
        });
    }

    #[Endpoint('Find a gate driver', 'Known drivers by name, phone or vehicle.')]
    public function drivers(Request $request): JsonResponse
    {
        // Sell or load (2026-12-31): the seller picks the driver at the sale,
        // the loader at the truck. Both rights already read this list's data.
        return $this->inFactory($request, [GateSales::PERMISSION_SELL, GateSales::PERMISSION_LOAD], function (int $companyId) use ($request): JsonResponse {
            $customerId = $request->input('filter.customer_id');
            $customerId = is_numeric($customerId) && (int) $customerId > 0 ? (int) $customerId : null;

            $rows = app(GateDrivers::class)->search($companyId, (string) $request->input('filter.search', ''), customerId: $customerId);

            // The agreed row (§8a), never the raw record: the app read
            // `last_vehicle` and `customer`, and got neither (2026-12-22).
            // Customer names read past the scopes, this company's or shared.
            $customers = DB::table('partners_partners')
                ->whereIn('id', $rows->pluck('customer_id')->filter()->unique())
                ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
                ->pluck('name', 'id');

            return response()->json(['data' => $rows->map(fn ($driver): array => [
                'id'           => $driver->id,
                'name'         => $driver->name,
                'phone'        => $driver->phone,
                'customer'     => isset($customers[$driver->customer_id]) ? ['id' => (int) $driver->customer_id, 'name' => $customers[$driver->customer_id]] : null,
                'last_vehicle' => $driver->last_vehicle_registration,
                'last_seen_at' => $driver->last_seen_at?->toIso8601String(),
            ])->values()]);
        });
    }

    #[Endpoint('Price a gate sale', 'The price the sale would get, before it is made. Money as strings.')]
    public function quote(Request $request): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_SELL, function (int $companyId) use ($request): JsonResponse {
            $data = $request->validate([
                'product_id'  => ['required', 'integer'],
                'quantity'    => ['required', 'integer', 'min:1', 'max:1000000'],
                'customer_id' => ['nullable', 'integer'],
            ]);

            $quote = app(GateSales::class)->quote($this->company($companyId), $data['customer_id'] ?? null, $data['product_id'], $data['quantity']);

            return response()->json(['data' => [
                'price_unit'       => $this->money($quote['price_unit']),
                'total'            => $this->money($quote['total']),
                'may_be_on_credit' => $quote['may_be_on_credit'],
            ]]);
        });
    }

    #[Endpoint('Gate sales', 'filter[to_load]=1 lists sales with bags still to load.')]
    public function sales(Request $request): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_LOAD, function (int $companyId) use ($request): JsonResponse {
            $sales = GateSale::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->with(['customer', 'product', 'invoice' => fn ($query) => $query->withoutGlobalScopes()])
                ->latest('id')
                ->limit(100)
                ->get();

            if ($request->boolean('filter.to_load')) {
                $sales = $sales->filter(fn (GateSale $sale): bool => $sale->remaining() > 0);
            }

            return response()->json(['data' => $sales->map(fn (GateSale $sale): array => $this->saleRow($sale))->values()]);
        });
    }

    #[Endpoint('Make a gate sale', 'payment is cash (with journal_id) or credit (only a customer on the credit list). Idempotency-Key header required.')]
    public function storeSale(Request $request, IdempotentWrites $writes): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_SELL, function (int $companyId) use ($request, $writes): JsonResponse {
            $data = $request->validate([
                'product_id'           => ['required', 'integer'],
                'quantity'             => ['required', 'integer', 'min:1', 'max:1000000'],
                'customer_id'          => ['nullable', 'integer'],
                'payment'              => ['required', 'in:cash,credit'],
                'journal_id'           => ['required_if:payment,cash', 'nullable', 'integer'],
                'gate_driver_id'       => ['nullable', 'integer'],
                'driver'               => ['nullable', 'array'],
                'driver.name'          => ['nullable', 'string', 'max:255'],
                'driver.phone'         => ['nullable', 'string', 'max:50'],
                'registration'         => ['nullable', 'string', 'max:50'],
            ]);
            $key = $this->key($request);

            return $writes->run($request, $companyId, 'water-factory.gate-sale', $data,
                fn (): int => app(GateSales::class)->sell($this->company($companyId), [
                    'product_id'           => $data['product_id'],
                    'quantity'             => $data['quantity'],
                    'customer_id'          => $data['customer_id'] ?? null,
                    'on_credit'            => $data['payment'] === 'credit',
                    'journal_id'           => $data['payment'] === 'cash' ? $data['journal_id'] : null,
                    'gate_driver_id'       => $data['gate_driver_id'] ?? null,
                    'driver'               => $data['driver'] ?? null,
                    'vehicle_registration' => $data['registration'] ?? null,
                ], $key)->id,
                fn (int $id, bool $replayed): ?JsonResponse => $this->saleResponse($companyId, $id, $replayed),
                key: $key,
            );
        });
    }

    #[Endpoint('Load a gate sale', 'Bags loaded against a sale; never more than is left. Idempotency-Key header required.')]
    public function loadSale(Request $request, IdempotentWrites $writes, int $sale): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_LOAD, function (int $companyId) use ($request, $writes, $sale): JsonResponse {
            $data = $request->validate([
                'quantity'     => ['required', 'integer', 'min:1', 'max:1000000'],
                'registration' => ['nullable', 'string', 'max:50'],
                'loaded_at'    => ['nullable', 'date'],
            ]);
            $record = GateSale::withoutGlobalScopes()->where('company_id', $companyId)->findOrFail($sale);
            $key = $this->key($request);

            return $writes->run($request, $companyId, 'water-factory.gate-load', $data + ['sale' => $sale],
                fn (): int                                                                       => app(GateLoading::class)->load($record, $data['quantity'], $key, $data['registration'] ?? null, $this->loadedAt($data['loaded_at'] ?? null))->id,
                fn (int $id, bool $replayed): ?JsonResponse                                      => $this->loadResponse($companyId, $id, $replayed),
                key: $key,
            );
        });
    }

    #[Endpoint('Load without an invoice', 'Route B: the bags leave stock now; the office invoices later. Idempotency-Key header required.')]
    public function storeLoad(Request $request, IdempotentWrites $writes): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_LOAD, function (int $companyId) use ($request, $writes): JsonResponse {
            $data = $request->validate([
                'product_id'     => ['required', 'integer'],
                'quantity'       => ['required', 'integer', 'min:1', 'max:1000000'],
                'customer_id'    => ['nullable', 'integer'],
                'gate_driver_id' => ['nullable', 'integer'],
                'driver'         => ['nullable', 'array'],
                'driver.name'    => ['nullable', 'string', 'max:255'],
                'driver.phone'   => ['nullable', 'string', 'max:50'],
                'registration'   => ['nullable', 'string', 'max:50'],
                'loaded_at'      => ['nullable', 'date'],
                'notes'          => ['nullable', 'string', 'max:2000'],
            ]);
            $key = $this->key($request);

            return $writes->run($request, $companyId, 'water-factory.gate-load', $data,
                fn (): int => app(GateLoading::class)->loadWithoutInvoice($this->company($companyId), [
                    'product_id'           => $data['product_id'],
                    'quantity'             => $data['quantity'],
                    'customer_id'          => $data['customer_id'] ?? null,
                    'gate_driver_id'       => $data['gate_driver_id'] ?? null,
                    'driver'               => $data['driver'] ?? null,
                    'driver_name'          => $data['driver']['name'] ?? null,
                    'vehicle_registration' => $data['registration'] ?? null,
                    'notes'                => $data['notes'] ?? null,
                ], $key, $this->loadedAt($data['loaded_at'] ?? null))->id,
                fn (int $id, bool $replayed): ?JsonResponse => $this->loadResponse($companyId, $id, $replayed),
                key: $key,
            );
        });
    }

    #[Endpoint('Gate loads', 'filter[invoice]=waiting lists loads waiting for an invoice.')]
    public function loads(Request $request): JsonResponse
    {
        // Read only: a guard picks the load for Mobile Money and the office reads
        // the loads waiting for invoice, so each of those rights opens the list
        // (app agent, 2026-12-22).
        return $this->inFactory($request, [GateSales::PERMISSION_LOAD, GateCollections::PERMISSION_RECORD, GateSales::PERMISSION_SELL], function (int $companyId) use ($request): JsonResponse {
            $loads = GateLoad::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->when($request->input('filter.invoice') === 'waiting', fn ($query) => $query->where('invoice_state', 'waiting'))
                ->with(['customer', 'product'])
                ->latest('id')
                ->limit(100)
                ->get();

            return response()->json(['data' => $loads->map(fn (GateLoad $load): array => $this->loadRow($load))->values()]);
        });
    }

    #[Endpoint('Invoice a waiting load', 'journal_id, or on_credit, or neither when security holds money for that load. Idempotency-Key header required.')]
    public function invoiceLoad(Request $request, IdempotentWrites $writes, int $load): JsonResponse
    {
        return $this->inFactory($request, GateSales::PERMISSION_SELL, function (int $companyId) use ($request, $writes, $load): JsonResponse {
            $data = $request->validate([
                'journal_id' => ['nullable', 'integer'],
                'on_credit'  => ['nullable', 'boolean'],
            ]);
            $record = GateLoad::withoutGlobalScopes()->where('company_id', $companyId)->findOrFail($load);

            return $writes->run($request, $companyId, 'water-factory.gate-invoice', $data + ['load' => $load],
                fn (): int                                                                          => app(GateSales::class)->invoiceLoad($record, $data['journal_id'] ?? null, (bool) ($data['on_credit'] ?? false))->id,
                fn (int $id, bool $replayed): ?JsonResponse                                         => $this->loadResponse($companyId, $id, $replayed),
                key: $this->key($request),
            );
        });
    }

    protected function saleResponse(int $companyId, int $id, bool $replayed): ?JsonResponse
    {
        $sale = GateSale::withoutGlobalScopes()->where('company_id', $companyId)->with(['customer', 'product', 'invoice' => fn ($query) => $query->withoutGlobalScopes()])->find($id);

        return $sale ? response()->json(['data' => $this->saleRow($sale), 'warnings' => []], $replayed ? 200 : 201) : null;
    }

    protected function loadResponse(int $companyId, int $id, bool $replayed): ?JsonResponse
    {
        $load = GateLoad::withoutGlobalScopes()->where('company_id', $companyId)->with(['customer', 'product'])->find($id);

        // D-GF-13: loading below stock is allowed, and said.
        $warnings = $load?->went_below_stock ? [__('water-factory::api.below-stock')] : [];

        return $load ? response()->json(['data' => $this->loadRow($load), 'warnings' => $warnings], $replayed ? 200 : 201) : null;
    }

    /** @return array<string, mixed> */
    protected function saleRow(GateSale $sale): array
    {
        return [
            'id'             => $sale->id,
            'customer'       => $sale->customer ? ['id' => $sale->customer->id, 'name' => $sale->customer->name] : null,
            'product'        => $sale->product ? ['id' => $sale->product->id, 'name' => $sale->product->name] : null,
            'quantity'       => (string) $sale->quantity,
            'remaining'      => (string) $sale->remaining(),
            'price_unit'     => $this->money((float) $sale->price_unit),
            'payment'        => $sale->on_credit ? 'credit' : 'paid',
            // Agreed row (plan 10 §8a): the phone shows the invoice number. The invoice is
            // read past the scopes (a cashier who does not own it must still see it), and
            // only when it belongs to the sale's own company.
            'invoice'        => $sale->invoice && (int) $sale->invoice->company_id === (int) $sale->company_id
                ? ['id' => $sale->invoice->id, 'name' => $sale->invoice->name]
                : null,
            'driver_name'    => $sale->driver_name,
            'gate_driver_id' => $sale->gate_driver_id,
            'registration'   => $sale->vehicle_registration,
            'created_at'     => $sale->created_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    protected function loadRow(GateLoad $load): array
    {
        return [
            'id'             => $load->id,
            'gate_sale_id'   => $load->gate_sale_id,
            'registration'   => $load->vehicle_registration,
            'driver_name'    => $load->driver_name,
            'gate_driver_id' => $load->gate_driver_id,
            'customer'       => $load->customer ? ['id' => $load->customer->id, 'name' => $load->customer->name] : null,
            'product'        => $load->product ? ['id' => $load->product->id, 'name' => $load->product->name] : null,
            'quantity'       => (string) $load->quantity,
            'loaded_at'      => $load->loaded_at?->toIso8601String(),
            'invoice_state'  => $load->invoice_state,
            'payment_state'  => $load->payment_state,
            'notes'          => $load->notes,
        ];
    }

    /** A phone may send a time from 72 hours back to 5 minutes ahead (offline). */
    protected function loadedAt(?string $value): ?Carbon
    {
        return $this->phoneTime($value, __('water-factory::api.loaded-at-range'));
    }
}
