<?php

namespace Systems365\Sale\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Systems365\Sale\Services\BooksSync\BooksSync;

/**
 * One short step of sending a company's waiting records to its Zoho Books.
 *
 * The payload is the company id only: what to send is read from the outbox,
 * so a job delivered twice finds the rows already sent and does nothing. A
 * step works for at most BooksSync::$stepSeconds and queues the next while
 * rows are due (Laravel Cloud gives a scaled-down worker 90 s).
 *
 * Nothing is retried by the queue itself: a row that failed has its own
 * retry time in the outbox, and `sales:books-sync-send` picks it up.
 */
class SendBooksSync implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 80;

    public int $tries = 1;

    public function __construct(public int $companyId) {}

    public function handle(BooksSync $sync): void
    {
        if ($sync->sendStep($this->companyId)) {
            static::dispatch($this->companyId);
        }
    }
}
