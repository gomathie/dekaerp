<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource\Pages;

use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageAddresses as BaseManageAddresses;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManageAddresses extends BaseManageAddresses
{
    use HasRecordNavigationTabs;

    protected static string $resource = CustomerResource::class;
}
