<?php

namespace Systems365\Account\Filament\Resources\VendorResource\Pages;

use Illuminate\Contracts\Support\Htmlable;
use Systems365\Account\Filament\Resources\PartnerResource\Pages\EditPartner;
use Systems365\Account\Filament\Resources\VendorResource;

class EditVendor extends EditPartner
{
    protected static string $resource = VendorResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('accounts::filament/resources/vendor/pages/edit-vendor.title');
    }
}
