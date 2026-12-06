<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource\Pages;

use Illuminate\Contracts\Support\Htmlable;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages\EditCustomer as BaseEditCustomer;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditCustomer extends BaseEditCustomer
{
    use HasRecordNavigationTabs;

    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('sales::filament/clusters/orders/resources/customer/pages/edit-customer.title');
    }
}
