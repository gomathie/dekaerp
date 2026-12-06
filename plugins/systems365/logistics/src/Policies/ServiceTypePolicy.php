<?php

namespace Systems365\Logistics\Policies;

class ServiceTypePolicy extends ConfigurationPolicy
{
    protected function subject(): string
    {
        return 'service::type';
    }
}
