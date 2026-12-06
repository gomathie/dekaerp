<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\PackagingResource\Pages;

use Systems365\Product\Filament\Resources\PackagingResource\Pages\ManagePackagings as BaseManagePackagings;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PackagingResource;

class ManagePackagings extends BaseManagePackagings
{
    protected static string $resource = PackagingResource::class;
}
