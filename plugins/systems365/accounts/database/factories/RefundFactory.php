<?php

namespace Systems365\Account\Database\Factories;

use Systems365\Account\Models\Move;

/**
 * @extends MoveFactory<Move>
 */
class RefundFactory extends MoveFactory
{
    protected $model = Move::class;

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Move $move) {
            //
        })->afterCreating(function (Move $move) {
            //
        })->refund();
    }
}
