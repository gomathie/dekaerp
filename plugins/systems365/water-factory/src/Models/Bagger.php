<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\WaterFactory\Enums\BaggerPayBasis;

/**
 * A person who packs sachets into outer bags (plan 13 GF-2, D-GF-2).
 *
 * Added and removed by the factory's admin; no DEKA login. Removing is a
 * soft delete so a past register line keeps its bagger (D-GF-2: "add or
 * remove bagging personnel" without losing who made what).
 */
class Bagger extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $table = 'water_factory_baggers';

    /** @var array<string, mixed> */
    protected $attributes = [
        'pay_basis' => 'fixed',
    ];

    protected $fillable = [
        'company_id',
        'name',
        'phone',
        'pay_basis',
        'rate_per_bag',
    ];

    protected function casts(): array
    {
        return [
            'pay_basis'    => BaggerPayBasis::class,
            'rate_per_bag' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $bagger): void {
            $bagger->creator_id ??= Auth::guard('web')->id();
        });

        // The pay report multiplies bags by this rate (GF-10), so a per-bag
        // bagger without one would silently be paid nothing, and a rate left
        // on a fixed-pay bagger would be paid on top of the wage.
        static::saving(function (self $bagger): void {
            if ($bagger->pay_basis === BaggerPayBasis::PER_BAG) {
                if ($bagger->rate_per_bag === null || (float) $bagger->rate_per_bag <= 0) {
                    throw ValidationException::withMessages([
                        'rate_per_bag' => __('water-factory::exceptions.bagger-needs-rate'),
                    ]);
                }

                return;
            }

            $bagger->rate_per_bag = null;
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
