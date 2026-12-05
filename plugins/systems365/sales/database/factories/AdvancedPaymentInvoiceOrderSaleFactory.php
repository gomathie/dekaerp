<?php

namespace Systems365\Sale\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Systems365\Sale\Models\AdvancedPaymentInvoice;
use Systems365\Sale\Models\AdvancedPaymentInvoiceOrderSale;
use Systems365\Sale\Models\Order;

/**
 * @extends Factory<AdvancedPaymentInvoiceOrderSale>
 */
class AdvancedPaymentInvoiceOrderSaleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = AdvancedPaymentInvoiceOrderSale::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'advance_payment_invoice_id' => AdvancedPaymentInvoice::factory(),
            'order_id'                   => Order::factory(),
        ];
    }
}
