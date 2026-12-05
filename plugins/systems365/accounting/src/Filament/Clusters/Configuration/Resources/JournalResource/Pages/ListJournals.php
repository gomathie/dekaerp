<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource\Pages;

use Systems365\Account\Filament\Resources\JournalResource\Pages\ListJournals as BaseListJournals;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\JournalResource;

class ListJournals extends BaseListJournals
{
    protected static string $resource = JournalResource::class;
}
