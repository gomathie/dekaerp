<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\Inventory\Database\Factories\PickBatchFactory;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Security\Models\User;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Traits\BelongsToCompany;

class PickBatch extends Model
{
    use BelongsToCompany;
    use HasFactory;

    public const SEQUENCE = 'inventories.pick_batch';

    protected $table = 'inventories_pick_batches';

    /**
     * The number and the state are written by PickBatches. The form chooses
     * the warehouse, the picker, the date and which deliveries.
     */
    protected $fillable = [
        'warehouse_id',
        'user_id',
        'scheduled_at',
        'note',
    ];

    protected $casts = [
        'state'        => PickBatchState::class,
        'scheduled_at' => 'datetime',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function picker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(PickBatchOperation::class);
    }

    public function operations(): BelongsToMany
    {
        return $this->belongsToMany(Operation::class, 'inventories_pick_batch_operations', 'pick_batch_id', 'operation_id')
            ->using(PickBatchOperation::class)
            ->withTimestamps();
    }

    /**
     * The deliveries in this batch, for Logistics WP-17.
     *
     * Scope-free and limited to this batch's company, moves included the same
     * way. A listener running as someone else, or with no company selected,
     * would otherwise see an empty relation and skip the round. This is a
     * read. It does not authorize the caller, and it is not a trip: there is
     * no vehicle, dock or stop on the batch.
     *
     * @return Collection<int, Operation>
     */
    public function deliveries(): Collection
    {
        $ids = PickBatchOperation::withoutGlobalScopes()
            ->where('pick_batch_id', $this->getKey())
            ->pluck('operation_id');

        return Operation::withoutGlobalScopes()
            ->where('company_id', $this->company_id)
            ->whereIn('id', $ids)
            ->with([
                'moves'                => fn ($query) => $query->withoutGlobalScopes()->where('company_id', $this->company_id),
                'moves.product'        => fn ($query) => $query->withoutGlobalScopes(),
                'moves.sourceLocation' => fn ($query) => $query->withoutGlobalScopes(),
                'partner'              => fn ($query) => $query->withoutGlobalScopes(),
                'operationType'        => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->get();
    }

    protected static function newFactory(): PickBatchFactory
    {
        return PickBatchFactory::new();
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (PickBatch $batch): void {
            $batch->state ??= PickBatchState::DRAFT;
            $batch->creator_id ??= Auth::id();

            // Same as a material request: the company is stamped during
            // creating, so the number has to be taken after that stamp.
            $batch->assignName();
        });
    }

    public function assignName(): void
    {
        if (filled($this->name) || ! $this->company_id) {
            return;
        }

        $defaults = [
            'name'            => 'Pick Batch',
            'prefix'          => 'PICK/%(year)/',
            'padding'         => 5,
            'reset_frequency' => SequenceResetFrequency::YEARLY,
        ];

        SequenceService::ensure(self::SEQUENCE, (int) $this->company_id, $defaults);

        $this->name = SequenceService::next(self::SEQUENCE, (int) $this->company_id, $defaults);
    }
}
