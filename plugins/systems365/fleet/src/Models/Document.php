<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Database\Factories\DocumentFactory;
use Systems365\Fleet\Enums\ContractPeriod;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Services\DocumentChecker;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Fleet\Support\FleetFiles;
use Systems365\Security\Models\User;
use Systems365\Support\Exceptions\CompanyMismatchException;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * One paper of a vehicle or a driver (Logistics plan WP-14, Fleet plan §2):
 * insurance, roadworthiness, permit, contract, licence, medical.
 *
 * Every rule is in the saving hook, so the screens, an import and a test all
 * meet the same refusals:
 *  - exactly one of vehicle_id and driver_id, and a type that fits it;
 *  - the company is the vehicle's or the driver's, read past the scopes,
 *    never the session's (the InheritsParentCompany rule, for two parents);
 *  - Fleet on for that company when a person saves (Gate::before lets a
 *    super admin skip the policy);
 *  - the recurring amount (O1) only for someone holding
 *    view_financials_fleet_document: hiding the field is not the only check.
 *
 * Whether a paper is expired or expiring is DocumentChecker's, nowhere else.
 */
class Document extends Model
{
    use BelongsToCompany;
    use HasFactory, SoftDeletes;

    protected $table = 'logistics_documents';

    public const FILE_DIRECTORY = 'fleet/documents';

    public const FINANCIALS_PERMISSION = 'view_financials_fleet_document';

    // company_id, next_post_at and creator_id are not fillable: the company
    // comes from the parent, the posting date from the contract start.
    protected $fillable = [
        'vehicle_id',
        'driver_id',
        'type',
        'number',
        'issued_at',
        'expires_at',
        'file_path',
        'notes',
        'recurring_amount',
        'period',
        'currency_id',
    ];

    protected $casts = [
        'type'             => DocumentType::class,
        'period'           => ContractPeriod::class,
        'issued_at'        => 'date',
        'expires_at'       => 'date',
        'next_post_at'     => 'date',
        'recurring_amount' => 'decimal:4',
    ];

    public function isContract(): bool
    {
        return $this->recurring_amount !== null;
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class)->withTrashed();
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

    /**
     * The vehicle's registration or the driver's name, for lists and messages.
     */
    public function subjectName(): string
    {
        if ($this->vehicle_id) {
            $vehicle = Vehicle::withoutGlobalScopes()->find($this->vehicle_id);

            return (string) ($vehicle?->registration_no ?? $vehicle?->name ?? '#'.$this->vehicle_id);
        }

        return (string) (Driver::withoutGlobalScopes()->find($this->driver_id)?->name ?? '#'.$this->driver_id);
    }

    protected static function newFactory(): DocumentFactory
    {
        return DocumentFactory::new();
    }

    protected static function booted(): void
    {
        // "saving" runs before BelongsToCompany's "creating", so the parent's
        // company is set first and the session's is never used.
        static::saving(fn (self $document) => $document->assertValid());

        static::creating(function (self $document): void {
            $document->creator_id ??= Auth::id();
        });

        // Driver::isLicenseExpired() is what dispatch and bookings (VB5) read,
        // so the licence paper keeps that date in step (WP-14).
        static::saved(fn (self $document) => $document->syncLicenceDate());
        static::deleted(fn (self $document) => $document->syncLicenceDate());
    }

    protected function assertValid(): void
    {
        if ((bool) $this->vehicle_id === (bool) $this->driver_id) {
            throw ValidationException::withMessages(['vehicle_id' => __('fleet::records.errors.document-one-subject')]);
        }

        $type = $this->type instanceof DocumentType ? $this->type : DocumentType::tryFrom((string) $this->type);

        // An insurance on a driver, or a licence on a vehicle, would never be
        // read by the check that matters for it.
        if (! $type || ($this->vehicle_id && ! $type->isForVehicle()) || ($this->driver_id && ! $type->isForDriver())) {
            throw ValidationException::withMessages(['type' => __('fleet::records.errors.document-type-mismatch')]);
        }

        $this->inheritCompany();

        if (Auth::check()) {
            FleetAccess::ensureEnabled((int) $this->company_id);
        }

        if ($this->issued_at && $this->expires_at && $this->expires_at->lt($this->issued_at)) {
            throw ValidationException::withMessages(['expires_at' => __('fleet::records.errors.document-expires-before-issue')]);
        }

        // A path typed into the request must never reach the disk read.
        if ($this->isDirty('file_path') && filled($this->file_path) && ! FleetFiles::isPath($this->file_path, self::FILE_DIRECTORY)) {
            throw ValidationException::withMessages(['file_path' => __('fleet::records.errors.file-type')]);
        }

        $this->guardContract();
    }

    protected function inheritCompany(): void
    {
        [$parentModel, $parentId] = $this->vehicle_id
            ? [Vehicle::class, $this->vehicle_id]
            : [Driver::class, $this->driver_id];

        if ($this->exists && ! $this->isDirty(['vehicle_id', 'driver_id', 'company_id'])) {
            return;
        }

        $parentCompanyId = $parentModel::withoutGlobalScopes()->withTrashed()->whereKey($parentId)->value('company_id');

        if ($parentCompanyId === null) {
            throw ValidationException::withMessages(['vehicle_id' => __('fleet::records.errors.document-one-subject')]);
        }

        if ($this->company_id === null) {
            $this->company_id = $parentCompanyId;

            return;
        }

        if ((int) $this->company_id !== (int) $parentCompanyId) {
            throw CompanyMismatchException::between('Document', class_basename($parentModel));
        }
    }

    protected function guardContract(): void
    {
        $contractFields = ['recurring_amount', 'period', 'currency_id'];

        // The amount is money: a person without the financial permission may
        // not set or change it, whatever the screen showed them.
        if (Auth::check() && $this->isDirty($contractFields)
            && ($this->exists || $this->recurring_amount !== null)
            && ! Auth::user()->can(self::FINANCIALS_PERMISSION)) {
            throw ValidationException::withMessages(['recurring_amount' => __('fleet::records.errors.contract-not-allowed')]);
        }

        if ($this->recurring_amount === null) {
            $this->period = null;
            $this->next_post_at = null;

            return;
        }

        if ((float) $this->recurring_amount <= 0) {
            throw ValidationException::withMessages(['recurring_amount' => __('fleet::records.errors.contract-amount')]);
        }

        if (! $this->period) {
            throw ValidationException::withMessages(['period' => __('fleet::records.errors.contract-period')]);
        }

        $this->currency_id ??= Company::withoutGlobalScopes()->whereKey($this->company_id)->value('currency_id');

        // The first unposted period starts with the contract. Set once: the
        // poster moves it forward after each posted period.
        if ($this->next_post_at === null) {
            $this->next_post_at = ($this->issued_at ?? now())->toDateString();
        }
    }

    protected function syncLicenceDate(): void
    {
        $type = $this->type instanceof DocumentType ? $this->type : DocumentType::tryFrom((string) $this->type);

        if ($type !== DocumentType::LICENCE || ! $this->driver_id) {
            return;
        }

        $current = app(DocumentChecker::class)->current($this->driver_id, DocumentType::LICENCE, subject: 'driver');

        // No licence paper left: keep the date typed on the driver.
        if (! $current) {
            return;
        }

        Driver::withoutGlobalScopes()
            ->whereKey($this->driver_id)
            ->update(['license_expires_at' => $current->expires_at?->toDateString()]);
    }
}
