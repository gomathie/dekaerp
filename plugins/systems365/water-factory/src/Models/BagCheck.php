<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * The shift's bag count (plan 13 GF-3): issued = finished + waste + returned.
 *
 * Never edited or deleted: a recount is a new row that names the one it
 * replaces, so the first count the office entered always stays readable.
 * The variance is kept as counted and never forced to zero.
 */
class BagCheck extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'water_factory_bag_checks';

    protected $guarded = ['*'];

    protected static string $parentCompanyModel = Shift::class;

    protected static string $parentCompanyKey = 'shift_id';

    protected static function booted(): void
    {
        // A count the office entered is evidence; a correction is a new row.
        static::updating(fn () => throw new LogicException('A bag check is never edited; record a new count.'));
        static::deleting(fn () => throw new LogicException('A bag check is never deleted; record a new count.'));
    }

    protected function casts(): array
    {
        return [
            'issued'          => 'decimal:4',
            'finished'        => 'decimal:4',
            'waste'           => 'decimal:4',
            'expected_return' => 'decimal:4',
            'actual_return'   => 'decimal:4',
            'variance'        => 'decimal:4',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_id');
    }

    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by_id');
    }
}
