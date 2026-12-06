<?php

namespace Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource\Pages;

use Systems365\Account\Filament\Resources\ProductResource\Pages\ManageAttributes as BaseManageAttributes;
use Systems365\Accounting\Filament\Clusters\Vendors\Resources\ProductResource;

class ManageAttributes extends BaseManageAttributes
{
    protected static string $resource = ProductResource::class;

    protected static string $relationship = 'attributes';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-swatch';
}
