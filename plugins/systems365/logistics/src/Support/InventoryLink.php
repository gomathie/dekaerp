<?php

namespace Systems365\Logistics\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Models\Delivery;
use Systems365\Logistics\Models\Shipment;
use Systems365\PluginManager\Support\PluginEntitlement;

/**
 * Whether Logistics may touch a company's Inventory deliveries (WP-17).
 *
 * Logistics does not depend on Inventory: a company may ship without
 * keeping stock. So before reading a delivery operation it asks whether the
 * Inventory tables exist on this server and whether the company holds the
 * Inventory grant. Both, every time; no answer is cached across requests.
 */
class InventoryLink
{
    /**
     * A delivery ready to leave or already validated: the two states the
     * warehouse can hand to transport.
     */
    public const SHIPPABLE_STATES = [OperationState::ASSIGNED, OperationState::DONE];

    public static function availableFor(?int $companyId): bool
    {
        return $companyId
            && Schema::hasTable('inventories_operations')
            && PluginEntitlement::enabledForCompany('inventories', $companyId);
    }

    public static function availableForCurrent(): bool
    {
        return Schema::hasTable('inventories_operations')
            && PluginEntitlement::enabledForCurrent('inventories');
    }

    /**
     * Deliveries of the given companies a dispatcher may pick from: outgoing,
     * ready or done, and not yet turned into a shipment. Scoped by the
     * caller's companies through the model's own scopes; the services check
     * every picked id again.
     *
     * @param  array<int, int>  $companyIds
     */
    public static function pickableDeliveries(array $companyIds): Builder
    {
        return Delivery::query()
            ->whereIn('company_id', $companyIds)
            ->whereIn('state', self::SHIPPABLE_STATES)
            ->whereHas('operationType', fn (Builder $query): Builder => $query->where('type', OperationTypeEnum::OUTGOING))
            ->whereNotIn('id', Shipment::withoutGlobalScopes()->whereNotNull('inventory_operation_id')->select('inventory_operation_id'))
            ->orderByDesc('scheduled_at');
    }

    /**
     * @param  array<int, int>  $companyIds
     * @return array<int, string>
     */
    public static function deliveryOptions(array $companyIds): array
    {
        return static::pickableDeliveries($companyIds)
            ->with(['partner' => fn ($query) => $query->withoutGlobalScopes()])
            ->limit(200)
            ->get()
            ->mapWithKeys(fn (Delivery $delivery): array => [
                $delivery->getKey() => trim($delivery->name.' · '.($delivery->partner?->name ?? '')),
            ])
            ->all();
    }
}
