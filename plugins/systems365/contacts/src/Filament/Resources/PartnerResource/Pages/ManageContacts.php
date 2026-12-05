<?php

namespace Systems365\Contact\Filament\Resources\PartnerResource\Pages;

use Systems365\Contact\Filament\Resources\PartnerResource;
use Systems365\Partner\Filament\Resources\PartnerResource\Pages\ManageContacts as BaseManageContacts;

class ManageContacts extends BaseManageContacts
{
    protected static string $resource = PartnerResource::class;
}
