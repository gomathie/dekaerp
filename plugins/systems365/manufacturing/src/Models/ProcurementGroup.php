<?php

namespace Systems365\Manufacturing\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Inventory\Models\ProcurementGroup as BaseProcurementGroup;

class ProcurementGroup extends BaseProcurementGroup
{
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'procurement_group_id');
    }
}
