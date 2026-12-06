<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Accounting\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Chatter\Filament\Actions as ChatterActions;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\EditCategory;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class EditProductCategory extends EditCategory
{
    use HasRecordNavigationTabs;

    protected static string $resource = ProductCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [

            ChatterActions\ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            ...parent::getHeaderActions(),
        ];
    }
}
