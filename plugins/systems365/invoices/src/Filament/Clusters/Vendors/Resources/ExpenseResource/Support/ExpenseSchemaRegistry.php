<?php

namespace Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource\Support;

use Systems365\Support\Filament\Contributions\AbstractSchemaRegistry;

/**
 * Lets plugins that depend on Invoices (Purchases: landed costs from duty
 * paid without a bill, I2 2026-12-02) add entries to the expense view
 * without Invoices referencing them.
 */
class ExpenseSchemaRegistry extends AbstractSchemaRegistry
{
    protected static function scope(): string
    {
        return 'expense';
    }
}
