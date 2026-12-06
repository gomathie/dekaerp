<?php

namespace Systems365\Account\Filament\Resources\CreditNoteResource\Pages;

use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\InvoiceResource\Pages\ListInvoices as ListRecords;

class ListCreditNotes extends ListRecords
{
    protected static string $resource = CreditNoteResource::class;
}
