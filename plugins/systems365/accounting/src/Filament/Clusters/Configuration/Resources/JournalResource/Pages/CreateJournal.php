<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource\Pages;

use Systems365\Account\Filament\Resources\JournalResource\Pages\CreateJournal as BaseCreateJournal;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource;

class CreateJournal extends BaseCreateJournal
{
    protected static string $resource = JournalResource::class;
}
