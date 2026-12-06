<?php

namespace Systems365\Account\Filament\Resources\BillResource\Support;

use Systems365\Support\Filament\Contributions\AbstractSchemaRegistry;

/**
 * Lets plugins that depend on Accounts (Purchases) add entries to the vendor
 * bill view without Accounts referencing them, as InvoiceSchemaRegistry does
 * for customer invoices (U111, 2026-12-02).
 */
class BillSchemaRegistry extends AbstractSchemaRegistry
{
    protected static function scope(): string
    {
        return 'bill';
    }
}
