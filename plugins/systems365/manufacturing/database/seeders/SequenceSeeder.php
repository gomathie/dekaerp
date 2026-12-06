<?php

namespace Systems365\Manufacturing\Database\Seeders;

use Illuminate\Database\Seeder;
use Systems365\Manufacturing\Models\Order;
use Systems365\Support\Services\SequenceService;

class SequenceSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        SequenceService::ensure('manufacturing.order', null, [
            'name'         => 'Manufacturing Order',
            'prefix'       => 'MO-',
            'initial_from' => Order::withoutGlobalScopes(),
        ]);
    }
}
