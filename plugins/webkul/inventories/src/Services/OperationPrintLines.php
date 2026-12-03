<?php

namespace Webkul\Inventory\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Webkul\Inventory\Enums\MoveState;
use Webkul\Inventory\Enums\OperationType as OperationTypeEnum;
use Webkul\Inventory\Enums\ProductTracking;
use Webkul\Inventory\Models\Delivery;
use Webkul\Inventory\Models\Dropship;
use Webkul\Inventory\Models\InternalTransfer;
use Webkul\Inventory\Models\Location;
use Webkul\Inventory\Models\Lot;
use Webkul\Inventory\Models\Move;
use Webkul\Inventory\Models\MoveLine;
use Webkul\Inventory\Models\Operation;
use Webkul\Inventory\Models\OperationType;
use Webkul\Inventory\Models\Package;
use Webkul\Inventory\Models\Product;
use Webkul\Inventory\Models\Receipt;
use Webkul\Partner\Models\Partner;
use Webkul\PluginManager\Support\PluginEntitlement;
use Webkul\Support\Models\UOM;
use Webkul\Support\Services\CompanyContext;

class OperationPrintLines
{
    /**
     * One row per move line for the pick list and the delivery slip.
     *
     * I6 batch picking can call this once per delivery after that branch
     * merges. It does not group rows and it does not print them: the pick
     * list shows the source location, and the delivery slip must not.
     *
     * Why the reads skip the global scopes: a move line's product, lot and
     * shelf are company-scoped, and a scoped relation returns nothing when
     * the actor cannot see the parent. The print would then look empty
     * instead of showing the operation's own lines. The company check below
     * is repeated because a super-admin gate skips the policy.
     *
     * @return Collection<int, array{
     *     product: string,
     *     quantity: float,
     *     uom: string,
     *     source_location: string,
     *     lot: ?string,
     *     expiry: ?string,
     *     tracked: bool,
     *     reserved: bool,
     *     done: bool,
     *     package: ?string,
     *     barcode: ?string,
     *     description: ?string,
     *     operation: string,
     *     customer: ?string
     * }>
     */
    public function rows(Operation $operation): Collection
    {
        $operation = $this->guard($operation);

        $lines = MoveLine::withoutGlobalScopes()
            ->where('operation_id', $operation->getKey())
            ->where('company_id', $operation->company_id)
            ->where('state', '!=', MoveState::CANCELED->value)
            ->get();

        $moves = Move::withoutGlobalScopes()
            ->where('operation_id', $operation->getKey())
            ->where('company_id', $operation->company_id)
            ->where('state', '!=', MoveState::CANCELED->value)
            ->when(
                $lines->isNotEmpty(),
                fn ($query) => $query->whereNotIn('id', $lines->pluck('move_id')->unique()->all()),
            )
            ->get();

        $products = $this->keyed(Product::class, $lines->pluck('product_id')->merge($moves->pluck('product_id')));
        $lots = $this->keyed(Lot::class, $lines->pluck('lot_id'));
        $locations = $this->keyed(Location::class, $lines->pluck('source_location_id')->merge($moves->pluck('source_location_id')));
        $uoms = $this->keyed(UOM::class, $lines->pluck('uom_id')->merge($moves->pluck('uom_id')));
        $packages = $this->keyed(Package::class, $lines->pluck('result_package_id'));
        $customer = $operation->partner_id
            ? Partner::withoutGlobalScopes()->whereKey($operation->partner_id)->value('name')
            : null;

        $rows = $lines->map(function (MoveLine $line) use ($products, $lots, $locations, $uoms, $packages, $operation, $customer): array {
            $product = $products->get($line->product_id);
            $lot = $lots->get($line->lot_id);

            return $this->row(
                product: $product,
                quantity: (float) $line->qty,
                uom: $uoms->get($line->uom_id)?->name,
                location: $locations->get($line->source_location_id),
                lot: $lot,
                reserved: $line->lot_id !== null || ! $this->tracked($product),
                done: $line->state === MoveState::DONE,
                package: $packages->get($line->result_package_id)?->name,
                description: $line->picking_description,
                operation: $operation,
                customer: is_string($customer) ? $customer : null,
            );
        });

        $unreserved = $moves->map(function (Move $move) use ($products, $locations, $uoms, $operation, $customer): array {
            return $this->row(
                product: $products->get($move->product_id),
                quantity: (float) $move->product_uom_qty,
                uom: $uoms->get($move->uom_id)?->name,
                location: $locations->get($move->source_location_id),
                lot: null,
                reserved: false,
                done: false,
                package: null,
                description: $move->description_picking,
                operation: $operation,
                customer: is_string($customer) ? $customer : null,
            );
        });

        return $rows->concat($unreserved)
            ->sortBy([
                ['source_location', 'asc'],
                ['product', 'asc'],
                ['lot', 'asc'],
            ])
            ->values();
    }

    /**
     * Why: the print is reached with an operation id. A user of another
     * company must be refused here, because the policy never runs for a
     * super admin and a missing relation would otherwise print a blank page.
     */
    private function guard(Operation $operation): Operation
    {
        $user = Auth::guard('web')->user();
        $stored = Operation::withoutGlobalScopes()->find($operation->getKey());

        if ($user === null || $stored === null) {
            throw ValidationException::withMessages([
                'operation' => __('inventories::print-lines.errors.not-allowed'),
            ]);
        }

        if (! app(CompanyContext::class)->mayWriteTo($stored->company_id)) {
            throw ValidationException::withMessages([
                'operation' => __('inventories::print-lines.errors.other-company'),
            ]);
        }

        if (! PluginEntitlement::enabledForCompany('inventories', (int) $stored->company_id)) {
            throw ValidationException::withMessages([
                'operation' => __('inventories::print-lines.errors.not-allowed'),
            ]);
        }

        $record = $this->viewRecord($stored);

        if ($record === null || ! $user->can('view', $record)) {
            throw ValidationException::withMessages([
                'operation' => __('inventories::print-lines.errors.not-allowed'),
            ]);
        }

        return $stored;
    }

    private function viewRecord(Operation $operation): ?Operation
    {
        $type = OperationType::withoutGlobalScopes()
            ->whereKey($operation->operation_type_id)
            ->value('type');

        $type = $type instanceof OperationTypeEnum ? $type : OperationTypeEnum::tryFrom((string) $type);

        $class = match ($type) {
            OperationTypeEnum::OUTGOING => Delivery::class,
            OperationTypeEnum::INCOMING => Receipt::class,
            OperationTypeEnum::INTERNAL => InternalTransfer::class,
            OperationTypeEnum::DROPSHIP => Dropship::class,
            default                     => null,
        };

        if ($class === null) {
            return null;
        }

        return $class::withoutGlobalScopes()->find($operation->getKey());
    }

    /**
     * @param  class-string  $model
     */
    private function keyed(string $model, Collection $ids): Collection
    {
        $ids = $ids->filter()->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return $model::withoutGlobalScopes()->whereKey($ids->all())->get()->keyBy('id');
    }

    private function tracked(?Product $product): bool
    {
        return in_array($product?->tracking, [ProductTracking::LOT, ProductTracking::SERIAL], true);
    }

    /**
     * @return array{
     *     product: string,
     *     quantity: float,
     *     uom: string,
     *     source_location: string,
     *     lot: ?string,
     *     expiry: ?string,
     *     tracked: bool,
     *     reserved: bool,
     *     done: bool,
     *     package: ?string,
     *     barcode: ?string,
     *     description: ?string,
     *     operation: string,
     *     customer: ?string
     * }
     */
    private function row(
        ?Product $product,
        float $quantity,
        ?string $uom,
        ?Location $location,
        ?Lot $lot,
        bool $reserved,
        bool $done,
        ?string $package,
        ?string $description,
        Operation $operation,
        ?string $customer,
    ): array {
        $tracked = $this->tracked($product);
        $expiry = $tracked && $product?->use_expiration_date && $lot?->expiration_date
            ? $lot->expiration_date->toDateString()
            : null;

        return [
            'product'         => (string) ($product?->name ?? ''),
            'quantity'        => $quantity,
            'uom'             => (string) $uom,
            'source_location' => (string) ($location?->full_name ?: $location?->name),
            'lot'             => $lot?->name,
            'expiry'          => $expiry,
            'tracked'         => $tracked,
            'reserved'        => $reserved || ! $tracked,
            'done'            => $done,
            'package'         => $package,
            'barcode'         => $product?->barcode,
            'description'     => $description,
            'operation'       => (string) $operation->name,
            'customer'        => $customer,
        ];
    }
}
