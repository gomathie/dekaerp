<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * What one bagger finished in one shift (plan 13 GF-4, workflow §4).
 *
 * Written only by BaggerRegister, which keeps finished = assigned - unused
 * and the shift's total in step. Not fillable.
 */
class BaggerLine extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'water_factory_bagger_lines';

    protected $guarded = ['*'];

    protected static string $parentCompanyModel = Shift::class;

    protected static string $parentCompanyKey = 'shift_id';

    protected function casts(): array
    {
        return [
            'assigned'        => 'integer',
            'unused_returned' => 'integer',
            'finished'        => 'integer',
            'exchanged'       => 'integer',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function bagger(): BelongsTo
    {
        return $this->belongsTo(Bagger::class)->withTrashed();
    }
}
