<?php

namespace Systems365\Account\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Systems365\Account\Models\Move;

class MoveReversed
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Move $move
    ) {}
}
