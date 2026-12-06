<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource\Pages;

use Systems365\Chatter\Filament\Actions\ChatterAction;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Product\Filament\Resources\CategoryResource\Pages\ViewCategory;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ViewProductCategory extends ViewCategory
{
    use HasRecordNavigationTabs;

    protected static string $resource = ProductCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [

            ChatterAction::make()
                ->resource(static::$resource)
                ->activityPlans($this->getRecord()->activityPlans()),
            ...parent::getHeaderActions(),
        ];
    }
}
