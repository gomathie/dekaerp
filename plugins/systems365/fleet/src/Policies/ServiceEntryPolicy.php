<?php

namespace Systems365\Fleet\Policies;

class ServiceEntryPolicy extends FleetPolicy
{
    protected function subject(): string
    {
        return 'service::entry';
    }
}
