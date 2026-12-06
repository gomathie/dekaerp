<?php

namespace Systems365\CustomerMessage\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Systems365\CustomerMessage\Services\MessageSender;

/**
 * One short step of sending a message. Laravel Cloud gives a scaled-down
 * worker 90 seconds and delivers at least once, so a step works for
 * MessageSender::STEP_SECONDS and queues the next. Safe to receive twice:
 * recipient rows are unique and claimed with a skip-locked row lock.
 */
class SendMessageStep implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 120;

    public int $tries = 1;

    public function __construct(public int $messageId) {}

    public function handle(MessageSender $sender): void
    {
        $sender->runStep($this->messageId);
    }
}
