<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources\TagResource\Pages;

use Systems365\Contact\Filament\Clusters\Configurations\Resources\TagResource;
use Systems365\Partner\Filament\Resources\TagResource\Pages\ManageTags as BaseManageTags;

class ManageTags extends BaseManageTags
{
    protected static string $resource = TagResource::class;
}
