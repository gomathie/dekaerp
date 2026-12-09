<?php

namespace Systems365\Support\Console\Commands;

use Illuminate\Console\Command;
use Systems365\Support\Services\SequenceFormatUpgrade;

/**
 * Converts the companies the number layout upgrade skipped while read-only,
 * once they can be written to again (owner, 2026-12-09). Scheduled hourly by
 * SupportServiceProvider; a company still read-only stays pending for the
 * next run. Safe to run at any time.
 */
class FinishNumberLayoutUpgrade extends Command
{
    protected $signature = 'sequences:finish-layout-upgrade';

    protected $description = 'Move the sequences of companies skipped while read-only to the modern number layout';

    public function handle(SequenceFormatUpgrade $upgrade): int
    {
        $result = $upgrade->finishPending();

        $this->info(sprintf(
            'Converted %d sequences in %d companies; %d still read-only.',
            $result['converted'],
            count($result['finished_companies']),
            count($result['still_read_only']),
        ));

        return self::SUCCESS;
    }
}
