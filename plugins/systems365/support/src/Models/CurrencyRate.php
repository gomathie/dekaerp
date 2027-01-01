<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Systems365\Security\Models\User;
use Systems365\Support\Database\Factories\CurrencyRateFactory;
use Systems365\Support\Traits\BelongsToCompany;

class CurrencyRate extends Model
{
    /**
     * Company-scoped (upstream #1875, UF-046c): a company's own rate is its
     * business, and the API listed, changed and deleted any company's rate
     * for anyone who could see the currency. Shared rates (no company) stay
     * visible to all. Readers that are given a company, such as
     * Currency::resolveRate(), read past the scopes on purpose.
     */
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'name',
        'rate',
        'currency_id',
        'creator_id',
        'company_id',
        'created_at',
    ];

    protected $casts = [
        'name' => 'date',
        // Twelve decimals, like the column (2026-12-04, weak currencies).
        'rate' => 'decimal:12',
    ];

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * A rate saved without a company stays shared, as before: stamping the
     * session's company would turn every hand-entered rate private.
     */
    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    public function getInverseRateAttribute()
    {
        if ($this->rate == 0) {
            return null;
        }

        return 1 / $this->rate;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($currencyRate) {
            $currencyRate->creator_id ??= Auth::id();
        });
    }

    protected static function newFactory(): CurrencyRateFactory
    {
        return CurrencyRateFactory::new();
    }
}
