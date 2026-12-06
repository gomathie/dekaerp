<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource;

class ListRecurringInvoiceTemplates extends ListRecords
{
    protected static string $resource = RecurringInvoiceTemplateResource::class;
}
