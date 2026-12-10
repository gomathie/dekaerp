<?php

namespace Systems365\Fleet\Policies;

class VehiclePolicy extends FleetPolicy
{
    protected function subject(): string
    {
        return 'vehicle';
    }
}
