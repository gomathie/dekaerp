<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Systems365\Fleet\Enums\TelematicsProvider;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * Per-company Fleet switch and GPS settings (one row per company).
 *
 * The GPS fields moved here from logistics_company_settings in F0 (Logistics
 * handover migration 2026_12_10_000001); the old columns are no longer read.
 */
class CompanySetting extends Model
{
    use BelongsToCompany;

    protected $table = 'fleet_company_settings';

    /**
     * Mirrors the column defaults, so an unsaved instance from forCompany()
     * reads as switched off rather than null.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_enabled'              => false,
        'booking_no_show_minutes' => 60,
        'booking_sms'             => false,
        // WP-14: without it a company with no saved row reads null and no
        // document would ever show as expiring.
        'document_alert_days'     => 30,
    ];

    protected $fillable = [
        'company_id',
        'is_enabled',
        'enabled_at',
        'disabled_at',
        'enabled_by_id',
        'telematics_provider',
        'telematics_server',
        'telematics_username',
        'telematics_password',
        'telematics_options',
        'booking_auto_approve_hours',
        'booking_max_hours',
        'booking_no_show_minutes',
        'booking_sms',
        'document_alert_days',
    ];

    protected $casts = [
        'is_enabled'                 => 'boolean',
        'enabled_at'                 => 'datetime',
        'disabled_at'                => 'datetime',
        'telematics_provider'        => TelematicsProvider::class,
        'telematics_options'         => 'array',
        'booking_sms'                => 'boolean',
        'booking_auto_approve_hours' => 'integer',
        'booking_max_hours'          => 'integer',
        'booking_no_show_minutes'    => 'integer',
        'document_alert_days'        => 'integer',
    ];

    // Null-safe, unlike Laravel's encrypted cast, which throws on null.
    // Stored with the same Crypt::encryptString as in Logistics, so values
    // copied across by the handover migration decrypt unchanged.
    protected function telematicsUsername(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Crypt::decryptString($value) : null,
            set: fn (?string $value) => $value ? Crypt::encryptString($value) : null,
        );
    }

    protected function telematicsPassword(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Crypt::decryptString($value) : null,
            set: fn (?string $value) => $value ? Crypt::encryptString($value) : null,
        );
    }

    /**
     * A GPS platform is connected when a provider is chosen and the connection
     * has somewhere to go.
     */
    public function hasTelematics(): bool
    {
        $provider = $this->telematics_provider;

        // A platform not offered (iTrackCare, TQ3) counts as not set up, so
        // no sync job or connection test ever reaches it.
        if (! $provider instanceof TelematicsProvider || ! $provider->isOffered()) {
            return false;
        }

        // Wialon signs in with an access token alone (kept in the password
        // field); the others with an account name. Wialon, ProTrack365 and
        // iTrackCare have a fixed address, so no server is typed for them.
        $signsIn = $provider === TelematicsProvider::WIALON
            ? filled($this->telematics_password)
            : filled($this->telematics_username);

        return $signsIn && ($provider->fixedHost() !== null || filled($this->telematics_server));
    }

    /**
     * The settings row of a company, whether or not it is active in the
     * session; an unsaved default instance when there is none.
     */
    public static function forCompany(int $companyId): self
    {
        return static::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->first()
            ?? new static(['company_id' => $companyId]);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function enabledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enabled_by_id');
    }
}
