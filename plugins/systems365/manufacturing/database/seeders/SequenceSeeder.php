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
            'name' => 'Manufacturing Order',
            // MO-260012 (owner, 2026-12-07); MO-00012 until then.
            ...SequenceService::modernFormat('MO', followsCompanyRestart: true),
            'initial_from' => Order::withoutGlobalScopes(),
        ]);
    }
}
