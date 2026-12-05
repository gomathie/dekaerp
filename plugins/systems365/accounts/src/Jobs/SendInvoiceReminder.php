<?php

namespace Systems365\Account\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Systems365\Account\Services\InvoiceReminders;

class SendInvoiceReminder implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 300;

    public int $timeout = 120;

    public function __construct(public int $reminderId) {}

    /**
     * Execute the job.
     */
    public function handle(InvoiceReminders $reminders): void
    {
        $reminders->deliver($this->reminderId);
    }
}
