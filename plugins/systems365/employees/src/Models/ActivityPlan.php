<?php

namespace Systems365\Employee\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Models\ActivityPlan as BaseActivityPlan;

class ActivityPlan extends BaseActivityPlan
{
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
