<?php

namespace Systems365\Logistics\Policies;

class VehicleTypePolicy extends ConfigurationPolicy
{
    protected function subject(): string
    {
        return 'vehicle::type';
    }
}
