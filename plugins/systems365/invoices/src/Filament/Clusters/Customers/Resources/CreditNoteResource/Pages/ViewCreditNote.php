<?php

namespace Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages;

use Systems365\Account\Filament\Resources\CreditNoteResource\Pages\ViewCreditNote as BaseViewInvoice;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource;

class ViewCreditNote extends BaseViewInvoice
{
    protected static string $resource = CreditNoteResource::class;
}
