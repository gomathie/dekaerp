<?php

namespace Systems365\Sale\Console\Commands;

use Illuminate\Console\Command;
use Systems365\Sale\Jobs\SendBooksSync;
use Systems365\Sale\Services\BooksSync\BooksSync;

/**
 * Every few minutes: queue a send for each connected company that has
 * something due (a retry whose time has come, or rows left after a pause
 * for Zoho's daily limit).
 */
class SendDueBooksSync extends Command
{
    protected $signature = 'sales:books-sync-send';

    protected $description = 'Send records waiting for Zoho Books';

    public function handle(BooksSync $sync): int
    {
        foreach ($sync->companiesWithDueItems() as $companyId) {
            SendBooksSync::dispatch($companyId);
        }

        return self::SUCCESS;
    }
}
