<?php

namespace Systems365\Account\Database\Factories;

use Systems365\Account\Models\Invoice;

/**
 * @extends MoveFactory<Invoice>
 */
class InvoiceFactory extends MoveFactory
{
    protected $model = Invoice::class;

    /**
     * Configure the model factory.
     */
    public function configure(): static
    {
        return $this->afterMaking(function (Invoice $invoice) {
            //
        })->afterCreating(function (Invoice $invoice) {
            //
        })->invoice();
    }
}
