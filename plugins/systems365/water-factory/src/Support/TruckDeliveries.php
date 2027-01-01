<?php

namespace Systems365\WaterFactory\Support;

use Systems365\Fleet\Models\Driver;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\WaterFactory\Models\CompanySetting;

/**
 * Whether a company can deliver with its own trucks from the factory.
 *
 * The water factory works without Logistics and Fleet (owner, 2027-01-02:
 * "some businesses may handle their logistics externally"; loading is
 * recorded at the gate and where the vehicle goes after is not the
 * factory's concern). Only the "Deliveries by our trucks" part, with its
 * trip loading and driver closeout, needs Logistics. This is the one rule
 * for that: screens, the flow set-up and switching on all ask it. The
 * class check comes first, so a server without Logistics installed never
 * loads a Logistics class.
 */
class TruckDeliveries
{
    public static function availableFor(int $companyId): bool
    {
        if (! class_exists(LogisticsAccess::class)) {
            return false;
        }

        return PluginEntitlement::enabledForCompany('logistics', $companyId)
            && LogisticsAccess::enabledFor($companyId);
    }

    /** The part is switched on and Logistics is there to carry it. */
    public static function usedBy(int $companyId): bool
    {
        return CompanySetting::forCompany($companyId)->uses('truck_deliveries')
            && static::availableFor($companyId);
    }

    /** Fleet is optional: a gate driver links to a Fleet driver only when Fleet is there. */
    public static function fleetAvailableFor(int $companyId): bool
    {
        return class_exists(Driver::class)
            && PluginEntitlement::enabledForCompany('fleet', $companyId);
    }
}
