<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A customer the factory lets load before paying (plan 13 D-GF-11).
 * Everyone else pays first.
 */
class CreditCustomer extends Model
{
    use BelongsToCompany;

    protected $table = 'water_factory_credit_customers';

    protected $fillable = ['company_id', 'partner_id'];

    protected static function booted(): void
    {
        static::saving(function (self $row): void {
            $partnerCompany = Partner::withoutGlobalScopes()->whereKey($row->partner_id)->whereNull('deleted_at')->first(['id', 'company_id']);

            // Only the company's own or a shared customer; a forged id from another tenant is refused.
            if (! $partnerCompany || ($partnerCompany->company_id !== null && (int) $partnerCompany->company_id !== (int) $row->company_id)) {
                throw ValidationException::withMessages([
                    'partner_id' => __('water-factory::exceptions.other-company'),
                ]);
            }

            $row->allowed_by_id ??= Auth::guard('web')->id();
        });
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    public static function allows(int $companyId, int $partnerId): bool
    {
        return static::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('partner_id', $partnerId)
            ->exists();
    }
}
