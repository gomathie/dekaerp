<?php

namespace Systems365\Logistics\Policies;

use Systems365\Logistics\Models\Trip;
use Systems365\Security\Models\User;

class TripPolicy extends LogisticsPolicy
{
    protected function subject(): string
    {
        return 'trip';
    }

    public function dispatch(User $user, Trip $trip): bool
    {
        return $this->recordAbility($user, 'dispatch', $trip);
    }

    public function complete(User $user, Trip $trip): bool
    {
        return $this->recordAbility($user, 'complete', $trip);
    }
}
