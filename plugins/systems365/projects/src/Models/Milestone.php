<?php

namespace Systems365\Project\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Project\Database\Factories\MilestoneFactory;
use Systems365\Security\Models\User;

class Milestone extends Model
{
    use HasCustomFields;
    use HasFactory;

    protected $table = 'projects_milestones';

    protected $fillable = [
        'name',
        'deadline',
        'is_completed',
        'completed_at',
        'project_id',
        'creator_id',
    ];

    protected $casts = [
        'is_completed' => 'boolean',
        'deadline'     => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($milestone) {
            $milestone->creator_id ??= Auth::id();
        });

        // UF-050e (upstream #1940): only the list switch set completed_at, so
        // a milestone completed from its create/edit dialog had no date. The
        // model keeps the two in step for every path; a date already given
        // (the API accepts one) is kept.
        static::saving(function (self $milestone) {
            if ($milestone->is_completed && ! $milestone->completed_at) {
                $milestone->completed_at = now();
            }

            if (! $milestone->is_completed) {
                $milestone->completed_at = null;
            }
        });
    }

    protected static function newFactory(): MilestoneFactory
    {
        return MilestoneFactory::new();
    }
}
