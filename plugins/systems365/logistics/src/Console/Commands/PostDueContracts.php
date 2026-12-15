<?php

namespace Systems365\Logistics\Console\Commands;

use Illuminate\Console\Command;
use Systems365\Logistics\Services\ContractPoster;

/**
 * Logistics plan §6b O1: posts each due period of a fleet contract as a
 * draft expense. Every rule is in ContractPoster; this only runs it.
 */
class PostDueContracts extends Command
{
    protected $signature = 'logistics:post-due-contracts';

    protected $description = 'Post due fleet contract periods as draft expenses';

    public function handle(ContractPoster $poster): int
    {
        $posted = $poster->postDue();

        $this->info("Contract periods posted: {$posted}.");

        return self::SUCCESS;
    }
}
