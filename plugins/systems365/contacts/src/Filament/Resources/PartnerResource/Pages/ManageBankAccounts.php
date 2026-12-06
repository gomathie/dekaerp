<?php

namespace Systems365\Contact\Filament\Resources\PartnerResource\Pages;

use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageBankAccounts as BaseManageBankAccounts;
use Systems365\Contact\Filament\Resources\PartnerResource;

class ManageBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = PartnerResource::class;
}
