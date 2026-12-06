<?php

namespace Systems365\Account\Filament\Resources\CustomerResource\Pages;

use Illuminate\Contracts\Support\Htmlable;
use Systems365\Account\Filament\Resources\CustomerResource;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\EditPartner;

class EditCustomer extends EditPartner
{
    protected static string $resource = CustomerResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('accounts::filament/resources/customer/pages/edit-customer.title');
    }
}
