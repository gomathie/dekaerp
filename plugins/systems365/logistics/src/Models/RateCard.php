<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\Logistics\Enums\RateBasis;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A company's standard prices for Logistics charges (WP-19, D19): one service
 * type (or any), bands of weight, volume or a flat price, per zone, between
 * two dates. Read only by RateCalculator; never by Sales (D1).
 */
class RateCard extends Model
{
    use BelongsToCompany;

    protected $table = 'logistics_rate_cards';

    /**
     * Mirrors the column defaults (see Shipment for why).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'basis'     => 'weight',
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'basis',
        'service_type_id',
        'product_id',
        'currency_id',
        'valid_from',
        'valid_until',
        'free_over_amount',
        'is_active',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'basis'            => RateBasis::class,
        'valid_from'       => 'date',
        'valid_until'      => 'date',
        'free_over_amount' => 'decimal:4',
        'is_active'        => 'boolean',
    ];

    public function lines(): HasMany
    {
        return $this->hasMany(RateLine::class)->orderBy('sort');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $card): void {
            $card->creator_id ??= Auth::id();
        });
    }
}
