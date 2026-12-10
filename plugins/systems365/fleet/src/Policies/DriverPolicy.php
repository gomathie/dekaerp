<?php

namespace Systems365\Fleet\Policies;

class DriverPolicy extends FleetPolicy
{
    protected function subject(): string
    {
        return 'driver';
    }
}
