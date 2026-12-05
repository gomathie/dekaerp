<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource;

class EditRecurringInvoiceTemplate extends EditRecord
{
    protected static string $resource = RecurringInvoiceTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }
}
