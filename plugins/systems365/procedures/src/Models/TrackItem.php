<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One procedure of a track, in order (plan 14 Task 8). Takes the track's
 * company; Training checks the procedure belongs to that same company.
 */
class TrackItem extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_track_items';

    protected static string $parentCompanyModel = Track::class;

    protected static string $parentCompanyKey = 'track_id';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }
}
