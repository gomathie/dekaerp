<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Inventory\Database\Factories\LotFactory;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\LotQualityState;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\ChecksCompanyConsistency;

class Lot extends Model
{
    use BelongsToCompany;
    use ChecksCompanyConsistency;
    use HasCustomFields;
    use HasFactory;

    protected $table = 'inventories_lots';

    protected $fillable = [
        'name',
        'description',
        'reference',
        'properties',
        'expiry_reminded',
        'expiration_date',
        'use_date',
        'removal_date',
        'alert_date',
        'product_id',
        'uom_id',
        'location_id',
        'company_id',
        'creator_id',
    ];

    /**
     * quality_state is written only by LotQuality. Leaving it off fillable
     * stops a form or API payload from releasing a held lot.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quality_state' => 'none',
    ];

    protected $casts = [
        'properties'      => 'array',
        'expiry_reminded' => 'boolean',
        'expiration_date' => 'datetime',
        'use_date'        => 'datetime',
        'removal_date'    => 'datetime',
        'alert_date'      => 'datetime',
        'quality_state'   => LotQualityState::class,
    ];

    public function companyConsistentFields(): array
    {
        return [
            'product_id' => Product::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UOM::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quantities(): HasMany
    {
        return $this->hasMany(ProductQuantity::class);
    }

    public function qualityDecisions(): HasMany
    {
        return $this->hasMany(LotQualityDecision::class);
    }

    public function getTotalQuantityAttribute()
    {
        return $this->quantities()
            ->whereHas('location', function ($query) {
                $query->where('type', LocationType::INTERNAL)
                    ->where('is_scrap', false);
            })
            ->sum('quantity');
    }

    public function generateLotNames(string $firstLot, int $count): array
    {
        preg_match_all('/\d+/', $firstLot, $matches);

        $caughtInitialNumber = $matches[0];

        if (empty($caughtInitialNumber)) {
            return $this->generateLotNames($firstLot.'0', $count);
        }

        $initialNumber = last($caughtInitialNumber);

        $padding = strlen($initialNumber);

        $splitted = preg_split('/'.preg_quote($initialNumber, '/').'/', $firstLot);

        $prefix = implode($initialNumber, array_slice($splitted, 0, -1));

        $suffix = last($splitted);

        $initialNumber = (int) $initialNumber;

        return array_map(fn ($i) => [
            'lot_name' => sprintf('%s%s%s', $prefix, str_pad($initialNumber + $i, $padding, '0', STR_PAD_LEFT), $suffix),
        ], range(0, $count - 1));
    }

    public static function getNextSerial(Company $company, Product $product): string
    {
        $lastSerial = static::where(function ($q) use ($company) {
            $q->where('company_id', $company->id)
                ->orWhereNull('company_id');
        })
            ->where('product_id', $product->id)
            ->orderBy('id', 'DESC')
            ->first();

        if ($lastSerial) {
            return (new static)->generateLotNames($lastSerial->name, 2)[1]['lot_name'];
        }

        return '0001';
    }

    protected static function newFactory(): LotFactory
    {
        return LotFactory::new();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($lot) {
            $lot->creator_id ??= Auth::id();
        });

        static::saving(function (self $lot): void {
            $lot->fillExpiryDates();
        });
    }

    /**
     * Lot dates from the product (I7, user 2026-12-02). A product with
     * "Expiration date" ticked keeps its periods in days: expiration from the
     * day the lot is created (the receipt), and best-before, removal and alert
     * that many days before expiration. Dates typed by hand are kept; when the
     * expiration date is changed, the other three follow it unless they were
     * changed in the same save. The product is read scope-free: the lot is
     * created during a receipt, whoever completes it.
     */
    public function fillExpiryDates(): void
    {
        $product = $this->product_id ? Product::withoutGlobalScopes()->find($this->product_id) : null;

        if (! $product || ! $product->use_expiration_date) {
            return;
        }

        if (! $this->expiration_date && ! $this->exists) {
            $this->expiration_date = now()->addDays((int) $product->expiration_time);
        }

        if (! $this->expiration_date) {
            return;
        }

        $expirationChanged = $this->isDirty('expiration_date');

        foreach (['use_date' => 'use_time', 'removal_date' => 'removal_time', 'alert_date' => 'alert_time'] as $date => $days) {
            if (! $this->{$date} || ($expirationChanged && ! $this->isDirty($date))) {
                $this->{$date} = $this->expiration_date->copy()->subDays((int) $product->{$days});
            }
        }
    }

    /**
     * Lots past their alert date and not yet past removal (I7): the one rule
     * for the "Expiring soon" list and Needs attention.
     */
    public function scopeExpiringSoon(Builder $query): Builder
    {
        return $query
            ->whereNotNull('alert_date')
            ->where('alert_date', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('removal_date')->orWhere('removal_date', '>', now()))
            ->where(fn (Builder $q) => $q->whereNull('expiration_date')->orWhere('expiration_date', '>', now()));
    }

    /**
     * Lots that should leave the shelf: past their removal date, or past
     * expiration when no removal date is set (I7). The same rule decides
     * which lots reservation skips (ProductQuantity::planReservation()).
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereRaw('COALESCE(inventories_lots.removal_date, inventories_lots.expiration_date) <= ?', [now()]);
    }

    /** Whether this lot should leave the shelf (same rule as scopeExpired()). */
    public function isExpired(): bool
    {
        $limit = $this->removal_date ?? $this->expiration_date;

        return $limit !== null && $limit->lte(now());
    }
}
