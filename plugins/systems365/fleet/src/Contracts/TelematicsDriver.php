<?php

namespace Systems365\Fleet\Contracts;

use Carbon\CarbonInterface;
use Systems365\Fleet\Models\Vehicle;

/**
 * One GPS platform (and version), as Fleet sees it (Fleet plan §5 T1).
 *
 * A driver is built for one company's settings by TelematicsDrivers::for()
 * and only talks to that company's account. It never writes to the
 * database: TelematicsFleetSync applies D21's rules for every platform.
 *
 * Every failure is a TelematicsException with a message safe to show; no
 * password, token or signature is ever put in one.
 *
 * @phpstan-type GpsVehicle array{device_ref: ?string, agent_id: ?string, plate: ?string, name: ?string, latitude: ?float, longitude: ?float, located_at: ?CarbonInterface, odometer_km: ?float}
 * @phpstan-type GpsPosition array{device_ref: ?string, agent_id: ?string, latitude: float, longitude: float, located_at: CarbonInterface, speed_kmh: ?float}
 */
interface TelematicsDriver
{
    public const CAPABILITY_VEHICLES = 'vehicles';

    public const CAPABILITY_POSITIONS = 'positions';

    public const CAPABILITY_DISTANCE = 'distance';

    /**
     * Whether the account signs in and answers; false on a refused sign-in.
     */
    public function testConnection(): bool;

    /**
     * Every vehicle of the account.
     *
     * @return list<GpsVehicle>
     */
    public function vehicles(): array;

    /**
     * The latest position of each vehicle of the account.
     *
     * @return list<GpsPosition>
     */
    public function positions(): array;

    /**
     * Kilometres driven by one vehicle in [from, until), or null when the
     * platform cannot say (no figure, or the vehicle is not linked to it).
     */
    public function distance(Vehicle $vehicle, CarbonInterface $from, CarbonInterface $until): ?float;

    /**
     * What this platform offers, so a screen shows only what works.
     *
     * @return list<string>
     */
    public function capabilities(): array;
}
