<?php

namespace Systems365\Contact\Filament\Resources;

use Systems365\Contact\Models\Address;
use Systems365\Partner\Filament\Resources\AddressResource as BaseAddressResource;

class AddressResource extends BaseAddressResource
{
    protected static ?string $model = Address::class;

    protected static bool $shouldRegisterNavigation = false;
}
