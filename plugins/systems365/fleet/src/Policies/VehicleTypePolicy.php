<?php

namespace Systems365\Fleet\Policies;

class VehicleTypePolicy extends ConfigurationPolicy
{
    protected function subject(): string
    {
        return 'vehicle::type';
    }
}
