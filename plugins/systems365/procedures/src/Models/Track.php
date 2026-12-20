<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A training track (plan 12 Task 8, D-SOP-9): an ordered list of a
 * company's published procedures, assigned to roles and/or people of that
 * company.
 *
 * Written only by Procedure\Services\Training, which repeats the module,
 * membership and manage_procedure_track checks. Only the name and the
 * description are fillable; items and assignees are written by the
 * service after checking every id against the track's company.
 */
class Track extends Model
{
    use BelongsToCompany;

    protected $table = 'procedures_tracks';

    protected $fillable = [
        'name',
        'description',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(TrackItem::class)->orderBy('sort')->orderBy('id');
    }

    public function assignees(): HasMany
    {
        return $this->hasMany(TrackAssignee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
