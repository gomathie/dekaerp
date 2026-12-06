<?php

namespace Systems365\CustomerMessage\Console\Commands;

use Illuminate\Console\Command;
use Systems365\CustomerMessage\Services\MessageSender;

class SendDueMessages extends Command
{
    protected $signature = 'customer-messages:send-due';

    protected $description = 'Start scheduled customer messages that are due, and restart any that stopped half way';

    public function handle(MessageSender $sender): int
    {
        $count = $sender->startDue();

        $this->info("Started or restarted {$count} message(s).");

        return self::SUCCESS;
    }
}
