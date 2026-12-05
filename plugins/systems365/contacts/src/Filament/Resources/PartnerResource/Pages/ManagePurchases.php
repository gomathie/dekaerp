<?php

namespace Systems365\Contact\Filament\Resources\PartnerResource\Pages;

use Systems365\Contact\Filament\Resources\PartnerResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManagePurchases as BaseManagePurchases;

/** The purchase orders tab on the Contacts screen (unified contacts, 2026-11-11). */
class ManagePurchases extends BaseManagePurchases
{
    protected static string $resource = PartnerResource::class;
}
