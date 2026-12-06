<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource\Pages;

use Systems365\Account\Filament\Resources\JournalResource\Pages\ViewJournal as BaseViewJournal;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource;

class ViewJournal extends BaseViewJournal
{
    protected static string $resource = JournalResource::class;
}
