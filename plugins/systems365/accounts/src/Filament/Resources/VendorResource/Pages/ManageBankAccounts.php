<?php

namespace Systems365\Account\Filament\Resources\VendorResource\Pages;

use Systems365\Account\Filament\Resources\PartnerResource\Pages\ManageBankAccounts as BaseManageBankAccounts;
use Systems365\Account\Filament\Resources\VendorResource;

class ManageBankAccounts extends BaseManageBankAccounts
{
    protected static string $resource = VendorResource::class;
}
