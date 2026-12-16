<?php

namespace Systems365\Fleet\Policies;

class DocumentPolicy extends FleetPolicy
{
    protected function subject(): string
    {
        return 'document';
    }
}
