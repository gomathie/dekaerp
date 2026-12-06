<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Account\Models\MoveLine;

class AccountMoveLine extends MoveLine
{
    public function __construct(array $attributes = [])
    {
        $this->mergeFillable([
            'purchase_order_line_id',
        ]);

        parent::__construct($attributes);
    }

    public function move()
    {
        return $this->belongsTo(AccountMove::class);
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(OrderLine::class, 'purchase_order_line_id');
    }
}
