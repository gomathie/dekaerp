<?php

namespace Systems365\Logistics\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Models\Delivery;
use Systems365\Inventory\Models\Location;
use Systems365\Inventory\Models\Move;
use Systems365\Inventory\Models\OperationType;
use Systems365\Logistics\Enums\LineType;
use Systems365\Logistics\Exceptions\DeliveryLinkRefused;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Support\InventoryLink;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Partner\Models\Partner;
use Systems365\Product\Models\Product;
use Systems365\Support\Services\CompanyContext;

/**
 * Turns an Inventory delivery operation into a draft shipment (WP-17, G4).
 *
 * Everything is read past the scopes and by key, filtered by the delivery's
 * own company, as ShipmentFromOrder does: the dispatcher may be looking at
 * another active company, and a scoped read would quietly see no moves and
 * make an empty shipment. The read does not authorise, so the caller is
 * checked here: Logistics and Inventory for that company, the shipment
 * create permission, membership of the company, and the right to view that
 * delivery in Inventory.
 *
 * The pick-batch tables are not used: a batch is the warehouse walk, a trip
 * is the vehicle's journey, and one delivery may be in both.
 */
class ShipmentFromDelivery
{
    public function __construct(protected ShipmentTotals $totals) {}

    public function create(int $operationId): Shipment
    {
        $delivery = $this->delivery($operationId);

        $companyId = (int) $delivery->company_id;

        $this->authorize($delivery);

        $existing = $this->existingShipment($operationId);

        if ($existing) {
            throw DeliveryLinkRefused::because('already-shipped', ['shipment' => $existing->name, 'delivery' => $delivery->name]);
        }

        $partner = $delivery->partner_id
            ? Partner::withoutGlobalScopes()->whereKey($delivery->partner_id)->first()
            : null;

        if (! $partner) {
            throw DeliveryLinkRefused::because('no-customer', ['delivery' => $delivery->name]);
        }

        try {
            return DB::transaction(function () use ($delivery, $companyId, $partner): Shipment {
                $source = Location::withoutGlobalScopes()->whereKey($delivery->source_location_id)->value('full_name');

                $shipment = Shipment::create([
                    'company_id'             => $companyId,
                    // The invoiced party is the commercial contact; the
                    // delivery's own partner may be one of its addresses.
                    'customer_id'            => $partner->parent_id ?: $partner->getKey(),
                    'delivery_address_id'    => $partner->getKey(),
                    'customer_reference'     => $delivery->name,
                    'origin_label'           => $source,
                    'destination_label'      => collect([$partner->name, $partner->city])->filter()->join(', '),
                    'planned_pickup_at'      => $delivery->scheduled_at,
                    'inventory_operation_id' => $delivery->getKey(),
                ]);

                foreach ($this->moves($delivery) as $sort => $move) {
                    $product = Product::withoutGlobalScopes()->whereKey($move->product_id)->first();

                    // A validated delivery ships what was picked; a ready one
                    // what was ordered.
                    $quantity = $delivery->state === OperationState::DONE
                        ? (float) $move->quantity
                        : (float) $move->product_uom_qty;

                    if ($quantity <= 0) {
                        continue;
                    }

                    // company_id is left to InheritsParentCompany: the line
                    // takes the shipment's company, never the session's.
                    $shipment->lines()->create([
                        'sort'        => $sort + 1,
                        'line_type'   => LineType::Internal,
                        'product_id'  => $move->product_id,
                        'description' => (string) ($product?->name ?? $move->name),
                        'quantity'    => $quantity,
                        'weight_kg'   => $product?->weight ? round((float) $product->weight * $quantity, 3) : null,
                        'volume_m3'   => $product?->volume ? round((float) $product->volume * $quantity, 3) : null,
                    ]);
                }

                $this->totals->recalculate($shipment);

                return $shipment->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            // Two people pressed at once; the unique key let one through.
            $existing = $this->existingShipment($operationId);

            throw DeliveryLinkRefused::because('already-shipped', ['shipment' => $existing?->name ?? '', 'delivery' => $delivery->name]);
        }
    }

    public function existingShipment(int $operationId): ?Shipment
    {
        // Scope-free: a shipment made in a company the session cannot see
        // still makes this delivery taken.
        return Shipment::withoutGlobalScopes()->where('inventory_operation_id', $operationId)->first();
    }

    /**
     * The delivery operation, read by key past the scopes, refused unless it
     * is an outgoing delivery that is ready or done.
     */
    public function delivery(int $operationId): Delivery
    {
        $delivery = Delivery::withoutGlobalScopes()->whereKey($operationId)->first();

        if (! $delivery || ! InventoryLink::availableFor((int) $delivery->company_id)) {
            throw DeliveryLinkRefused::because('not-found');
        }

        $type = OperationType::withoutGlobalScopes()->whereKey($delivery->operation_type_id)->value('type');
        $type = $type instanceof OperationTypeEnum ? $type : OperationTypeEnum::tryFrom((string) $type);

        if ($type !== OperationTypeEnum::OUTGOING) {
            throw DeliveryLinkRefused::because('not-a-delivery', ['delivery' => $delivery->name]);
        }

        if (! in_array($delivery->state, InventoryLink::SHIPPABLE_STATES, true)) {
            throw DeliveryLinkRefused::because('not-ready', [
                'delivery' => $delivery->name,
                'state'    => $delivery->state?->getLabel() ?? '',
            ]);
        }

        return $delivery;
    }

    /**
     * Fails closed. A global role is true for every company id, so
     * membership is asked separately, and the Inventory view permission
     * keeps someone who may not see deliveries from copying one.
     */
    public function authorize(Delivery $delivery): void
    {
        $companyId = (int) $delivery->company_id;

        LogisticsAccess::ensureEnabled($companyId);

        if (! InventoryLink::availableFor($companyId)) {
            throw DeliveryLinkRefused::because('not-found');
        }

        if (! Auth::check()) {
            return;
        }

        Gate::authorize('create', Shipment::class);

        if (! app(CompanyContext::class)->mayWriteTo($companyId) || ! Auth::user()->can('view', $delivery)) {
            throw DeliveryLinkRefused::because('not-found');
        }
    }

    /**
     * @return iterable<int, Move>
     */
    protected function moves(Delivery $delivery): iterable
    {
        return Move::withoutGlobalScopes()
            ->where('operation_id', $delivery->getKey())
            ->where('company_id', $delivery->company_id)
            ->where('state', '!=', MoveState::CANCELED)
            ->orderBy('id')
            ->get();
    }
}
