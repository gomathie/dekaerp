<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\PackagingResource\Pages;

use Systems365\Product\Filament\Resources\PackagingResource\Pages\ManagePackagings as BaseManagePackagings;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\PackagingResource;

class ManagePackagings extends BaseManagePackagings
{
    protected static string $resource = PackagingResource::class;
}
