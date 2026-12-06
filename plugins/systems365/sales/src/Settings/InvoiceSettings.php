<?php

namespace Systems365\Sale\Settings;

use Spatie\LaravelSettings\Settings;
use Systems365\Account\Enums\InvoicePolicy;

class InvoiceSettings extends Settings
{
    public InvoicePolicy $invoice_policy;

    public static function group(): string
    {
        return 'sales_invoicing';
    }
}
