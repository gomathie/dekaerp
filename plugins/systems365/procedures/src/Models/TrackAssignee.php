<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\Role;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Who a track is for (plan 14 Task 8): one role or one person per row (a
 * database check refuses both or neither). A role is global, so it reaches
 * only people who are members of the track's company (Training::tracksFor).
 */
class TrackAssignee extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_track_assignees';

    protected static string $parentCompanyModel = Track::class;

    protected static string $parentCompanyKey = 'track_id';

    protected $fillable = [];

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
