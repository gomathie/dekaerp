<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\AccountResource\Pages;

use Systems365\Account\Filament\Resources\AccountResource\Pages\ManageAccounts as BaseManageAccounts;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\AccountResource;

class ManageAccounts extends BaseManageAccounts
{
    protected static string $resource = AccountResource::class;
}
