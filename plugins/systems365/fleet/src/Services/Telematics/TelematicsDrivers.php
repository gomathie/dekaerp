<?php

namespace Systems365\Fleet\Services\Telematics;

use Systems365\Fleet\Contracts\TelematicsDriver;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;

/**
 * Which driver talks to a company's GPS platform (Fleet plan T1): from
 * `telematics_provider` and, for PILOT, `telematics_options.api_version`
 * (missing = v2, so every company set up before T2 keeps working).
 */
class TelematicsDrivers
{
    /**
     * @throws TelematicsException when no platform is set up
     */
    public static function for(CompanySetting $settings): TelematicsDriver
    {
        // hasTelematics() also refuses a platform that is not offered.
        if (! $settings->hasTelematics()) {
            throw TelematicsException::because(TelematicsException::NOT_CONFIGURED);
        }

        return match ($settings->telematics_provider) {
            TelematicsProvider::PILOT => TelematicsAddress::pilotVersion($settings) === 'v3'
                ? new PilotV3Driver($settings)
                : new PilotV2Driver($settings),
            TelematicsProvider::WIALON      => new WialonDriver($settings),
            TelematicsProvider::PROTRACK365,
            TelematicsProvider::ITRACKCARE  => new ProTrackDriver($settings),
        };
    }
}
