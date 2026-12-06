<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\IncotermResource\Pages;

use Systems365\Account\Filament\Resources\IncotermResource\Pages\ManageIncoterms as BaseManageIncoterms;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\IncotermResource;

class ManageIncoterms extends BaseManageIncoterms
{
    protected static string $resource = IncotermResource::class;
}
