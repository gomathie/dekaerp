<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource\Tables;

use Filament\Tables\Table;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource as BaseCustomerResource;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return BaseCustomerResource::table($table)
            ->contentGrid([
                'sm'  => 1,
                'md'  => 2,
                'xl'  => 3,
                '2xl' => 3,
            ]);
    }
}
