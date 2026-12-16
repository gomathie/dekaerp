<?php

namespace Systems365\Fleet\Policies;

class FuelEntryPolicy extends FleetPolicy
{
    protected function subject(): string
    {
        return 'fuel::entry';
    }
}
