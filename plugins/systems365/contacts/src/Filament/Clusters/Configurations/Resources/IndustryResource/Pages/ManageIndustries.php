<?php

namespace Systems365\Contact\Filament\Clusters\Configurations\Resources\IndustryResource\Pages;

use Systems365\Contact\Filament\Clusters\Configurations\Resources\IndustryResource;
use Systems365\Partner\Filament\Resources\IndustryResource\Pages\ManageIndustries as BaseManageIndustries;

class ManageIndustries extends BaseManageIndustries
{
    protected static string $resource = IndustryResource::class;
}
