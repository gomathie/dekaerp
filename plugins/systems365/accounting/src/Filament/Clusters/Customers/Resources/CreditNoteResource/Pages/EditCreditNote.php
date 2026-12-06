<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource\Pages;

use Systems365\Account\Filament\Resources\CreditNoteResource\Pages\EditCreditNote as BaseCreditNote;
use Systems365\Accounting\Filament\Clusters\Customers\Resources\CreditNoteResource;

class EditCreditNote extends BaseCreditNote
{
    protected static string $resource = CreditNoteResource::class;
}
