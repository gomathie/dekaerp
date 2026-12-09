<?php

namespace Systems365\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\Scrap;
use Systems365\Support\Services\SequenceService;

class SequenceSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        SequenceService::ensure('inventories.scrap', null, [
            'name' => 'Scrap',
            ...SequenceService::modernFormat('SP', followsCompanyRestart: true),
            'initial_from' => Scrap::withoutGlobalScopes(),
        ]);

        OperationType::withTrashed()->get()->each(
            fn (OperationType $operationType) => $operationType->ensureSequence()
        );
    }
}
