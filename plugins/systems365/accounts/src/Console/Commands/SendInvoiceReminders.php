<?php

namespace Systems365\Account\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Systems365\Account\Services\InvoiceReminders;

#[Signature('invoices:send-reminders')]
#[Description('Queue due invoice reminders for companies that enabled them.')]
class SendInvoiceReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(InvoiceReminders $reminders): int
    {
        // An uninstalled module has no reminder ledger to scan.
        if (Schema::hasTable('accounts_invoice_reminders')) {
            $reminders->queueDue();
        }

        return self::SUCCESS;
    }
}
