<?php

namespace Systems365\Logistics\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Where a trip's planned distance and ETA come from (D18).
 *
 * Manual is always available: kilometres typed by hand. OSRM is a map
 * service the company (or the platform) runs; its public demo server forbids
 * production use, so it needs an address of its own. The distance actually
 * driven comes from the GPS platform and is stored apart from these.
 */
enum RoutingSource: string implements HasLabel
{
    case MANUAL = 'manual';

    case OSRM = 'osrm';

    public function getLabel(): string
    {
        return match ($this) {
            self::MANUAL => __('logistics::enums/routing-source.manual'),
            self::OSRM   => __('logistics::enums/routing-source.osrm'),
        };
    }
}
