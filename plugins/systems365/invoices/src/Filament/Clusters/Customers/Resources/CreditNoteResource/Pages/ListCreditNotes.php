<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages;

use Systems365\Account\Filament\Resources\CreditNoteResource\Pages\ListCreditNotes as BaseListInvoices;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource;

class ListCreditNotes extends BaseListInvoices
{
    protected static string $resource = CreditNoteResource::class;
}
