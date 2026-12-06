<?php

namespace Systems365\Inventory\Filament\Clusters\Configurations\Resources\PackagingResource\Pages;

use Systems365\Inventory\Filament\Clusters\Configurations\Resources\PackagingResource;
use Systems365\Product\Filament\Resources\PackagingResource\Pages\ManagePackagings as BaseManagePackagings;

class ManagePackagings extends BaseManagePackagings
{
    protected static string $resource = PackagingResource::class;
}
