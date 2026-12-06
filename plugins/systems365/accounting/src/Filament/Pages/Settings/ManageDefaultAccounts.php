<?php

namespace Systems365\Accounting\Filament\Pages\Settings;

use Systems365\Accounting\Filament\Clusters\PluginSettings;
use Systems365\Accounting\Filament\Clusters\Settings\Pages\ManageDefaultAccounts as BaseManageDefaultAccounts;
use UnitEnum;

class ManageDefaultAccounts extends BaseManageDefaultAccounts
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-default-accounts';
}
