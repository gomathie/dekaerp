<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A training track (plan 14, D-SOP-9).
 *
 * Task 1 declares only the class, so TrackResource can name it and Shield
 * generates manage_procedure_track. Its table, procedures_tracks, is created
 * by Task 8's migration 2026_12_18_000006; nothing reads or writes this
 * model before then (TrackResource refuses every visit).
 */
class Track extends Model
{
    use BelongsToCompany;

    protected $table = 'procedures_tracks';

    protected $fillable = [];
}
