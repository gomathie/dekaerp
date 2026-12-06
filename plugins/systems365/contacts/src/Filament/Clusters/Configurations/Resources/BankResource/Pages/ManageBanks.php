<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources\BankResource\Pages;

use Systems365\Contact\Filament\Clusters\Configurations\Resources\BankResource;
use Systems365\Partner\Filament\Resources\BankResource\Pages\ManageBanks as BaseManageBanks;

class ManageBanks extends BaseManageBanks
{
    protected static string $resource = BankResource::class;
}
