<?php

namespace Systems365\Logistics\Policies;

class PackageTypePolicy extends ConfigurationPolicy
{
    protected function subject(): string
    {
        return 'package::type';
    }
}
