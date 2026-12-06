<?php

namespace Systems365\Sale\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Systems365\Invoice\Models\Invoice as BaseInvoice;

class Invoice extends BaseInvoice
{
    public function salesOrders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'sales_order_invoices', 'move_id', 'order_id');
    }
}
