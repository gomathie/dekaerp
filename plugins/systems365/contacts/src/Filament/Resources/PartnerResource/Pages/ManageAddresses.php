<?php

namespace Systems365\Contact\Filament\Resources\PartnerResource\Pages;

use Systems365\Contact\Filament\Resources\PartnerResource;
use Systems365\Partner\Filament\Resources\PartnerResource\Pages\ManageAddresses as BaseManageAddresses;

class ManageAddresses extends BaseManageAddresses
{
    protected static string $resource = PartnerResource::class;
}
