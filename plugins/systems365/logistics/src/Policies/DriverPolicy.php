<?php

namespace Systems365\Logistics\Policies;

class DriverPolicy extends LogisticsPolicy
{
    protected function subject(): string
    {
        return 'driver';
    }
}
