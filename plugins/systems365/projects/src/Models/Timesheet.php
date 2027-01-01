<?php

namespace Systems365\Project\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Analytic\Models\Record;

class Timesheet extends Record
{
    protected static function boot()
    {
        parent::boot();

        // UF-052a (upstream #1900): a line moved to another task recomputes
        // both tasks. Only the new one used to be, so the old task kept the
        // hours and the time was counted twice.
        static::saved(function (Timesheet $timesheet) {
            Task::recomputeHours($timesheet->task_id);

            if ($timesheet->wasChanged('task_id') && ($old = $timesheet->getOriginal('task_id'))) {
                Task::recomputeHours((int) $old);
            }
        });

        static::deleted(function (Timesheet $timesheet) {
            Task::recomputeHours($timesheet->task_id);
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
