<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;

/**
 * One row on the factory's differences list (plan 13 A-GF-5, D-GF-12).
 *
 * Bags, finished water and money short or over share this list and one
 * decision step. Opened by the service that found it (MaterialCheck for
 * bags); decided only by a manager in GF-9. Not fillable: nobody types a
 * difference in.
 */
class Difference extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_differences';

    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'state' => 'open',
    ];

    protected function casts(): array
    {
        return [
            'kind'       => DifferenceKind::class,
            'state'      => DifferenceState::class,
            'quantity'   => 'decimal:4',
            'amount'     => 'decimal:4',
            'decided_at' => 'datetime',
            'undone_at'  => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by_id');
    }

    public function chargedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'charged_user_id');
    }
}
