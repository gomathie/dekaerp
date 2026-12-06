<?php

namespace Systems365\Logistics\Policies;

class ExpenseCategoryPolicy extends ConfigurationPolicy
{
    protected function subject(): string
    {
        return 'expense::category';
    }
}
