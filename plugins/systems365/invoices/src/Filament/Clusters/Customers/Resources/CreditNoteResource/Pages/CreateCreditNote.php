<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages;

use Systems365\Account\Filament\Resources\CreditNoteResource\Pages\CreateCreditNote as BaseCreateInvoice;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource;

class CreateCreditNote extends BaseCreateInvoice
{
    protected static string $resource = CreditNoteResource::class;
}
