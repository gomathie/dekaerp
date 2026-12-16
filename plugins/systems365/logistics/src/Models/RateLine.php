<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One price of a rate card: a zone (or everywhere) and a band
 * [min_measure, max_measure). Price = fixed_price + unit_price × measure.
 */
class RateLine extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = RateCard::class;

    protected static string $parentCompanyKey = 'rate_card_id';

    protected $table = 'logistics_rate_lines';

    protected $attributes = [
        'min_measure' => 0,
        'fixed_price' => 0,
        'unit_price'  => 0,
        'sort'        => 0,
    ];

    protected $fillable = [
        'rate_card_id',
        'rate_zone_id',
        'min_measure',
        'max_measure',
        'fixed_price',
        'unit_price',
        'sort',
        'company_id',
    ];

    protected $casts = [
        'min_measure' => 'decimal:3',
        'max_measure' => 'decimal:3',
        'fixed_price' => 'decimal:4',
        'unit_price'  => 'decimal:4',
        'sort'        => 'integer',
    ];

    /**
     * Inclusive lower bound, exclusive upper bound, so touching bands
     * (0-100, 100-500) never both claim 100 kg.
     */
    public function coversMeasure(float $measure): bool
    {
        return $measure >= (float) $this->min_measure
            && ($this->max_measure === null || $measure < (float) $this->max_measure);
    }

    public function priceFor(float $measure): float
    {
        return round((float) $this->fixed_price + (float) $this->unit_price * $measure, 4);
    }

    public function rateCard(): BelongsTo
    {
        return $this->belongsTo(RateCard::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(RateZone::class, 'rate_zone_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
