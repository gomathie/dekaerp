<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource\Pages;

use Systems365\Account\Filament\Resources\JournalResource\Pages\EditJournal as BaseEditJournal;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource;

class EditJournal extends BaseEditJournal
{
    protected static string $resource = JournalResource::class;
}
