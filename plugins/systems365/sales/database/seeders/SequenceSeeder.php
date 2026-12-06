<?php

namespace Systems365\Sale\Database\Seeders;

use Illuminate\Database\Seeder;
use Systems365\Sale\Models\Order;
use Systems365\Support\Services\SequenceService;

class SequenceSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        SequenceService::ensure('sales.order', null, [
            'name'         => 'Sales Order',
            'prefix'       => 'SO-',
            'initial_from' => Order::withoutGlobalScopes(),
        ]);
    }
}
