<?php

namespace Systems365\Procedure\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Procedure\Database\Factories\ProcedureFactory;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A written procedure (plan 14, D-SOP-3): a header and ordered steps.
 *
 * The columns here are the draft. Readers see only a published procedure,
 * and from Task 4 its published version snapshot, never these columns while
 * an editor is changing them (D-SOP-4).
 *
 * Its company is always its folder's (InheritsParentCompany), never the
 * session's: a staff member working in another company, or an import, must
 * not file a procedure under the wrong tenant. Only ProcedureWriter writes
 * one, after repeating every guard; company_id, state, the dates and
 * search_text are therefore not fillable.
 *
 * No OwnershipScope: everyone in the company with the read permission reads
 * every published procedure (§4 Q3).
 */
class Procedure extends Model
{
    use BelongsToCompany;
    use HasFactory;
    use InheritsParentCompany;

    protected $table = 'procedures_procedures';

    /**
     * A check due within this many days shows "Due soon" (plan 14 Task 7:
     * due = next check within 7 days).
     */
    public const CHECK_DUE_SOON_DAYS = 7;

    protected static string $parentCompanyModel = Folder::class;

    protected static string $parentCompanyKey = 'folder_id';

    protected $fillable = [
        'folder_id',
        'title',
        'summary',
        'difficulty',
        'minutes',
        'tools',
        'safety_note',
        'owner_id',
        'check_every_days',
    ];

    protected $attributes = [
        'state'            => 'draft',
        'difficulty'       => 'easy',
        'check_every_days' => 90,
    ];

    protected function casts(): array
    {
        return [
            'state'            => ProcedureState::class,
            'difficulty'       => Difficulty::class,
            'minutes'          => 'integer',
            'check_every_days' => 'integer',
            'checked_at'       => 'datetime',
            'published_at'     => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('state'), ProcedureState::PUBLISHED->value);
    }

    public function isPublished(): bool
    {
        return $this->state === ProcedureState::PUBLISHED;
    }

    /**
     * When the procedure was last confirmed correct: the owner's check, else
     * its first publication (D-SOP-7). Null while it was never published.
     */
    public function lastCheckedAt(): ?CarbonInterface
    {
        return $this->checked_at ?? $this->published_at;
    }

    /**
     * When the next check falls due, or null when nothing is to check: not
     * published, or an interval of 0 ("never", D-SOP-7). The one rule the
     * library badge uses; plan 14 Task 7 builds its lists on it.
     */
    public function nextCheckAt(): ?CarbonInterface
    {
        $last = $this->lastCheckedAt();

        if (! $this->isPublished() || (int) $this->check_every_days <= 0 || ! $last) {
            return null;
        }

        return $last->copy()->addDays((int) $this->check_every_days);
    }

    /**
     * draft, overdue, due-soon (within CHECK_DUE_SOON_DAYS), checked, or
     * archived. A published procedure with no interval counts as checked.
     */
    public function checkStatus(?CarbonInterface $now = null): string
    {
        if ($this->state === ProcedureState::ARCHIVED) {
            return 'archived';
        }

        if (! $this->isPublished()) {
            return 'draft';
        }

        $now ??= now();
        $next = $this->nextCheckAt();

        return match (true) {
            $next === null                                                             => 'checked',
            $next->lessThanOrEqualTo($now)                                             => 'overdue',
            $next->lessThanOrEqualTo($now->copy()->addDays(self::CHECK_DUE_SOON_DAYS)) => 'due-soon',
            default                                                                    => 'checked',
        };
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Who last confirmed the procedure still correct; written only by
     * ProcedureChecks::markChecked() (not fillable).
     */
    public function checkedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(Step::class)->orderBy('sort')->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->orderBy('id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(Version::class)->orderBy('number');
    }

    /**
     * The newest published version: what readers see (D-SOP-4), whatever the
     * draft columns say. Read past the scopes by this procedure's key: the
     * version belongs to the procedure, so whoever was allowed to hold the
     * procedure is judged already, and CompanyScope must not hide it from
     * staff working in another of their companies.
     */
    public function currentVersion(): ?Version
    {
        if (! $this->exists) {
            return null;
        }

        return Version::withoutGlobalScopes()
            ->where('procedure_id', $this->getKey())
            ->orderByDesc('number')
            ->first();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'procedures_procedure_tag', 'procedure_id', 'tag_id');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'procedures_procedure_product', 'procedure_id', 'product_id');
    }

    protected static function newFactory(): ProcedureFactory
    {
        return ProcedureFactory::new();
    }
}
