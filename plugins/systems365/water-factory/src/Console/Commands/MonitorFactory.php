<?php

namespace Systems365\WaterFactory\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Inventory\Models\Lot;
use Systems365\WaterFactory\Enums\CloseoutState;
use Systems365\WaterFactory\Models\Closeout;

/**
 * Daily check of held lots older than a day and closeouts left open
 * (plan 11 WF-11). Logs ids only, never customer names.
 */
class MonitorFactory extends Command
{
    protected $signature = 'water-factory:monitor';

    protected $description = 'Log held lots older than a day and closeouts left open';

    public function handle(): int
    {
        $held = Lot::withoutGlobalScopes()
            ->where('quality_state', LotQualityState::HELD)
            ->where('updated_at', '<', now()->subDay())
            ->pluck('id');

        $open = Closeout::withoutGlobalScopes()
            ->where('state', CloseoutState::OPEN)
            ->pluck('id');

        Log::info('water-factory.monitor', [
            'held_lot_ids'      => $held->all(),
            'open_closeout_ids' => $open->all(),
        ]);

        $this->info('Held lots: '.$held->count().'. Open closeouts: '.$open->count().'.');

        return self::SUCCESS;
    }
}
