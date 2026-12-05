<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\Inventory\Database\Factories\MaterialRequestFactory;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Traits\BelongsToCompany;

class MaterialRequest extends Model
{
    use BelongsToCompany;
    use HasFactory;

    public const SEQUENCE = 'inventories.material_request';

    protected $table = 'inventories_material_requests';

    /**
     * State, the number, who decided, and the documents this request produced
     * are written by MaterialRequests. A form payload must not set them.
     */
    protected $fillable = [
        'warehouse_id',
        'location_id',
        'needed_on',
        'note',
    ];

    protected $casts = [
        'state'      => MaterialRequestState::class,
        'needed_on'  => 'date',
        'decided_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(MaterialRequestLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    protected static function newFactory(): MaterialRequestFactory
    {
        return MaterialRequestFactory::new();
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (MaterialRequest $request): void {
            $request->state ??= MaterialRequestState::DRAFT;
            $request->creator_id ??= Auth::id();

            // company_id is stamped by BelongsToCompany in an earlier creating
            // callback. Numbering here, not on saving, is what sees that stamp.
            // On saving the company is still empty and the name is left null.
            $request->assignName();
        });
    }

    /**
     * Per company (SequenceService::ensure before next). A missing company
     * counter would otherwise share one sequence with every company.
     */
    public function assignName(): void
    {
        if (filled($this->name) || ! $this->company_id) {
            return;
        }

        $defaults = [
            'name'            => 'Material Request',
            'prefix'          => 'MR/%(year)/',
            'padding'         => 5,
            'reset_frequency' => SequenceResetFrequency::YEARLY,
        ];

        SequenceService::ensure(self::SEQUENCE, (int) $this->company_id, $defaults);

        $this->name = SequenceService::next(self::SEQUENCE, (int) $this->company_id, $defaults);
    }
}
