<?php

namespace Systems365\Sale\Filament\Pages\Settings;

use Systems365\Sale\Filament\Clusters\PluginSettings;
use Systems365\Sale\Filament\Clusters\Settings\Pages\ManageQuotationAndOrder as BaseManageQuotationAndOrder;
use UnitEnum;

class ManageQuotationAndOrder extends BaseManageQuotationAndOrder
{
    protected static ?string $cluster = PluginSettings::class;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?string $slug = 'manage-quotation-and-order';
}
