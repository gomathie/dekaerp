<?php

namespace Systems365\Accounting\Models;

use Systems365\Account\Models\MoveLine as BaseMoveLine;

class MoveLine extends BaseMoveLine
{
    public function move()
    {
        return $this->belongsTo(Invoice::class);
    }
}
