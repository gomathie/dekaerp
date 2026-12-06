<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource\Pages\ManageBills as BaseManageBills;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;

class ManageBills extends BaseManageBills
{
    protected static string $resource = QuotationResource::class;
}
