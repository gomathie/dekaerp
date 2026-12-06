<?php

namespace Systems365\Purchase\Database\Seeders;

use Illuminate\Database\Seeder;
use Systems365\Purchase\Models\Order;
use Systems365\Support\Services\SequenceService;

class SequenceSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        SequenceService::ensure('purchases.order', null, [
            'name'         => 'Purchase Order',
            'prefix'       => 'PO-',
            'initial_from' => Order::withoutGlobalScopes(),
        ]);
    }
}
