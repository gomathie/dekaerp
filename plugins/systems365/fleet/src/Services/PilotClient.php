<?php

namespace Systems365\Fleet\Services;

use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Services\Telematics\PilotV2Driver;
use Systems365\Support\Models\Company;

/**
 * The PILOT v2 entry points as they were before T1, kept so existing callers
 * and tests work unchanged (Fleet plan T1: "nothing changes for a company on
 * PILOT v2"). The work is done by Telematics\PilotV2Driver and
 * TelematicsFleetSync; new code calls those through TelematicsDrivers::for().
 */
class PilotClient
{
    /**
     * @throws TelematicsException
     */
    public function testConnection(CompanySetting $settings): bool
    {
        return (new PilotV2Driver($settings))->testConnection();
    }

    /**
     * @return array{created: int, updated: int, skipped: int, missing: int}
     *
     * @throws TelematicsException
     */
    public function syncFleet(Company $company, CompanySetting $settings): array
    {
        return app(TelematicsFleetSync::class)->syncFleet((int) $company->getKey(), $settings, new PilotV2Driver($settings));
    }
}
