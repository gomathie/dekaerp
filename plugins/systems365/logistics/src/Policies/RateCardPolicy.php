<?php

namespace Systems365\Logistics\Policies;

/**
 * Rate cards and zones are one company's own (WP-19, D19): the form
 * requires a company, so the shared-row branch of ConfigurationPolicy never
 * applies to them.
 */
class RateCardPolicy extends ConfigurationPolicy
{
    protected function subject(): string
    {
        return 'rate::card';
    }
}
