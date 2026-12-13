<?php

namespace Systems365\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Plan 12 PL-D6: which price list a customer buys at, in one company.
 *
 * Its own table, not a column on the contact: a shared contact (no company)
 * can buy at a different list in each company, and a list belongs to one
 * company. The row takes its list's company (InheritsParentCompany), so the
 * company is never the actor's choice.
 */
class CustomerPriceList extends Model
{
    use BelongsToCompany, InheritsParentCompany;

    protected static string $parentCompanyModel = PriceList::class;

    protected static string $parentCompanyKey = 'price_list_id';

    protected $table = 'products_partner_price_lists';

    protected $fillable = [
        'partner_id',
        'price_list_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (CustomerPriceList $assignment): void {
            $assignment->creator_id ??= Auth::id();
        });

        /*
         * Only the list's own company's contacts, or shared ones, may buy at
         * it. Without this, one company could attach its list to another
         * client's customer by id. Read past the scopes: a contact the actor
         * cannot see must still be refused, not silently accepted.
         */
        static::saving(function (CustomerPriceList $assignment): void {
            $partner = Partner::withoutGlobalScopes()->withTrashed()->find($assignment->partner_id);

            if (! $partner || ($partner->company_id !== null && $partner->company_id !== $assignment->company_id)) {
                throw ValidationException::withMessages([
                    'partner_id' => __('products::models/price-list.partner-other-company'),
                ]);
            }
        });
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function priceList(): BelongsTo
    {
        return $this->belongsTo(PriceList::class, 'price_list_id');
    }
}
