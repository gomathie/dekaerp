<?php

namespace Systems365\Logistics\Policies;

class VehiclePolicy extends LogisticsPolicy
{
    protected function subject(): string
    {
        return 'vehicle';
    }
}
