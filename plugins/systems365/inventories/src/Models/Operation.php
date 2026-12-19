<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Inventory\Database\Factories\OperationFactory;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\MoveType;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Enums\OperationType as OperationTypeEnum;
use Systems365\Inventory\Enums\ProcureMethod;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource;
use Systems365\Inventory\Models\Concerns\ChecksCrossCompanyTransfer;
use Systems365\Partner\Models\Partner;
use Systems365\Purchase\Models\Order as PurchaseOrder;
use Systems365\Sale\Models\Order as SaleOrder;
use Systems365\Security\Models\User;
use Systems365\Security\Traits\HasOwnershipScope;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\ChecksCompanyConsistency;
use Throwable;

class Operation extends Model
{
    use BelongsToCompany;
    use ChecksCompanyConsistency;
    use ChecksCrossCompanyTransfer;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity, HasOwnershipScope;

    public const ACTIVITY_PLAN_PLUGIN = 'inventories';

    protected $table = 'inventories_operations';

    protected $fillable = [
        'name',
        'origin',
        'move_type',
        'state',
        'is_favorite',
        'description',
        'has_deadline_issue',
        'is_printed',
        'is_locked',
        'deadline',
        'scheduled_at',
        'closed_at',
        'user_id',
        'owner_id',
        'operation_type_id',
        'source_location_id',
        'destination_location_id',
        'back_order_id',
        'return_id',
        'partner_id',
        'company_id',
        'creator_id',
        'procurement_group_id',
        'sale_order_id',
    ];

    protected $casts = [
        'state'              => OperationState::class,
        'move_type'          => MoveType::class,
        'is_favorite'        => 'boolean',
        'has_deadline_issue' => 'boolean',
        'is_printed'         => 'boolean',
        'is_locked'          => 'boolean',
        'deadline'           => 'datetime',
        'scheduled_at'       => 'datetime',
        'closed_at'          => 'datetime',
    ];

    public function getModelTitle(): string
    {
        return match ($this->operationType?->type) {
            OperationTypeEnum::INCOMING => __('inventories::models/operation.titles.incoming'),
            OperationTypeEnum::OUTGOING => __('inventories::models/operation.titles.outgoing'),
            OperationTypeEnum::INTERNAL => __('inventories::models/operation.titles.internal'),
            OperationTypeEnum::DROPSHIP => __('inventories::models/operation.titles.dropship'),
            default                     => __('inventories::models/operation.title'),
        };
    }

    public function getChatterResourceUrl(): string
    {
        try {
            return OperationResource::getUrl('view', ['record' => $this], panel: 'admin');
        } catch (Throwable $e) {
            return '';
        }
    }

    protected function getLogAttributeLabels(): array
    {
        return [
            'name'                          => __('inventories::models/operation.log-attributes.name'),
            'origin'                        => __('inventories::models/operation.log-attributes.origin'),
            'move_type'                     => __('inventories::models/operation.log-attributes.move_type'),
            'state'                         => __('inventories::models/operation.log-attributes.state'),
            'is_favorite'                   => __('inventories::models/operation.log-attributes.is_favorite'),
            'description'                   => __('inventories::models/operation.log-attributes.description'),
            'has_deadline_issue'            => __('inventories::models/operation.log-attributes.has_deadline_issue'),
            'is_printed'                    => __('inventories::models/operation.log-attributes.is_printed'),
            'is_locked'                     => __('inventories::models/operation.log-attributes.is_locked'),
            'deadline'                      => __('inventories::models/operation.log-attributes.deadline'),
            'scheduled_at'                  => __('inventories::models/operation.log-attributes.scheduled_at'),
            'closed_at'                     => __('inventories::models/operation.log-attributes.closed_at'),
            'user.name'                     => __('inventories::models/operation.log-attributes.user'),
            'owner.name'                    => __('inventories::models/operation.log-attributes.owner'),
            'operationType.name'            => __('inventories::models/operation.log-attributes.operation-type'),
            'sourceLocation.full_name'      => __('inventories::models/operation.log-attributes.source-location'),
            'destinationLocation.full_name' => __('inventories::models/operation.log-attributes.destination-location'),
            'backOrder.name'                => __('inventories::models/operation.log-attributes.back-order'),
            'return.name'                   => __('inventories::models/operation.log-attributes.return'),
            'partner.name'                  => __('inventories::models/operation.log-attributes.partner'),
            'company.name'                  => __('inventories::models/operation.log-attributes.company'),
            'creator.name'                  => __('inventories::models/operation.log-attributes.creator'),
        ];
    }

    public function return(): BelongsTo
    {
        return $this->belongsTo(self::class, 'return_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(self::class, 'return_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class)->withTrashed();
    }

    public function sourceLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function backOrderOf(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function returnOf(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function partner(): BelongsTo
    {
        // A deleted contact keeps its name on its old documents (UF-041, upstream
        // #1732/#1739); without it they showed no name and could not be printed.
        // Emails and SMS still refuse a deleted contact.
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moves(): HasMany
    {
        return $this->hasMany(Move::class, 'operation_id');
    }

    public function moveLines(): HasMany
    {
        return $this->hasMany(MoveLine::class, 'operation_id');
    }

    public function packages(): HasManyThrough
    {
        return $this->hasManyThrough(Package::class, MoveLine::class, 'operation_id', 'id', 'id', 'result_package_id');
    }

    public function packageLevels(): HasMany
    {
        return $this->hasMany(PackageLevel::class, 'operation_id');
    }

    public function procurementGroup(): BelongsTo
    {
        return $this->belongsTo(ProcurementGroup::class, 'procurement_group_id');
    }

    public function purchaseOrders(): BelongsToMany
    {
        return $this->belongsToMany(PurchaseOrder::class, 'purchases_order_operations', 'inventory_operation_id', 'purchase_order_id');
    }

    public function saleOrder(): BelongsTo
    {
        return $this->belongsTo(SaleOrder::class, 'sale_order_id');
    }

    /**
     * Still to be done: confirmed, waiting or ready. One rule for the
     * inventory cards, the Overview figures and the "late" list (I3,
     * 2026-12-01): each used to carry its own copy, and copies drift.
     */
    public function scopeOpenWork(Builder $query): Builder
    {
        return $query->whereIn('state', [OperationState::CONFIRMED, OperationState::WAITING, OperationState::ASSIGNED]);
    }

    /** Open work past its deadline or scheduled date, or flagged by a deadline issue. */
    public function scopeLate(Builder $query): Builder
    {
        return $query->openWork()
            ->where(function (Builder $query): void {
                $query->where('has_deadline_issue', true)
                    ->orWhereDate('deadline', '<', today())
                    ->orWhereDate('scheduled_at', '<', today());
            });
    }

    /** Open work that is the remainder of a partly done receipt or delivery. */
    public function scopeOpenBackorders(Builder $query): Builder
    {
        return $query->openWork()->whereNotNull('back_order_id');
    }

    /**
     * This operation as the typed record its policy is registered on
     * (Receipt, Delivery, InternalTransfer, Dropship), read past the scopes;
     * null for a type with no screen of its own. The base Operation has no
     * policy, so a permission asked of it directly is never answered.
     */
    public function typedRecord(): ?self
    {
        if (static::class !== self::class) {
            return $this;
        }

        $type = OperationType::withoutGlobalScopes()
            ->whereKey($this->operation_type_id)
            ->value('type');

        $type = $type instanceof OperationTypeEnum ? $type : OperationTypeEnum::tryFrom((string) $type);

        $class = match ($type) {
            OperationTypeEnum::OUTGOING => Delivery::class,
            OperationTypeEnum::INCOMING => Receipt::class,
            OperationTypeEnum::INTERNAL => InternalTransfer::class,
            OperationTypeEnum::DROPSHIP => Dropship::class,
            default                     => null,
        };

        return $class === null ? null : $class::withoutGlobalScopes()->find($this->getKey());
    }

    /**
     * UF-040 (upstream #1789, #1776): validating or cancelling a transfer
     * moves stock, so it needs the update permission of its type. The
     * Validate button was hidden only by state and the barcode screen asked
     * nothing, so a user who could only view receipts could receive goods.
     * Fails closed: no user, or a type with no policy, is refused.
     */
    public function mayBeProcessedBy(mixed $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        $record = $this->typedRecord();

        return $record !== null && $user->can('update', $record);
    }

    public function nextTransfersQuery()
    {
        $returnIds = $this->returns()->pluck('id');

        $nextTransferIds = $this->moves()
            ->with(['moveDestinations:id,operation_id'])
            ->get()
            ->flatMap(fn (Move $move) => $move->moveDestinations->pluck('operation_id'))
            ->filter()
            ->unique()
            ->values();

        $query = self::query()
            ->whereIn('id', $nextTransferIds)
            ->distinct();

        if ($returnIds->isNotEmpty()) {
            $query->whereNotIn('id', $returnIds);
        }

        return $query;
    }

    public function nextTransfers()
    {
        return $this->nextTransfersQuery()->get();
    }

    public function getShowNextOperationsAttribute(): bool
    {
        return $this->nextTransfersQuery()->exists();
    }

    protected static function newFactory(): OperationFactory
    {
        return OperationFactory::new();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($operation) {
            $operation->creator_id ??= Auth::id();

            $operation->user_id ??= Auth::id();

            $operation->state ??= OperationState::DRAFT;
        });

        static::created(function ($operation) {
            $operation->update(['name' => $operation->name]);
        });

        static::updating(function ($operation) {
            $originalOperationTypeId = $operation->getOriginal('operation_type_id');

            if (
                $originalOperationTypeId === null
                || $originalOperationTypeId === $operation->operation_type_id
            ) {
                return;
            }

            $operationType = OperationType::withTrashed()->find($operation->operation_type_id);

            $operation->source_location_id = $operationType?->source_location_id;

            $operation->destination_location_id = $operationType?->destination_location_id;
        });

        static::updated(function ($operation) {
            if ($operation->wasChanged('operation_type_id')) {
                $operation->updateChildrenNames();
            }

            if (
                $operation->wasChanged('source_location_id')
                || $operation->wasChanged('destination_location_id')
            ) {
                $operation->moves()->where('is_scraped', false)->get()->each(function ($move) use ($operation) {
                    $move->source_location_id = $operation->source_location_id ?? $operation->operationType?->source_location_id;

                    $move->destination_location_id = $operation->destination_location_id ?? $operation->operationType?->destination_location_id;

                    $move->save();
                });
            }
        });

        static::saving(function ($operation) {
            $operation->updateName();
        });

        static::saved(function ($operation) {
            $operation->computeDeadline();

            $operation->computeScheduledAt();

            $operation->saveQuietly();
        });

        // UF-043c (upstream #1793): moves keep a null-on-delete link, so
        // deleting a ready transfer left its moves holding their reservation
        // and the stock could not be sold. Cancel the open ones first. Read
        // past the scopes by the transfer's key: the actor may not see them.
        static::deleting(function (Operation $operation) {
            $openMoves = Move::withoutGlobalScopes()
                ->where('operation_id', $operation->getKey())
                ->whereNotIn('state', [MoveState::DONE->value, MoveState::CANCELED->value])
                ->get();

            if ($openMoves->isNotEmpty()) {
                InventoryFacade::cancelMoves($openMoves);
            }
        });
    }

    public function confirmAdditionalMoves()
    {
        if (in_array($this->state, [OperationState::DONE, OperationState::CANCELED])) {
            return;
        }

        if ($this->moves->isEmpty() && $this->packageLevels->isEmpty()) {
            return;
        }

        if ($this->moves->some(fn (Move $move) => $move->additional)) {
            InventoryFacade::confirmTransfer($this);
        }

        InventoryFacade::confirmMoves(
            $this->moves->filter(fn (Move $move) => $move->state === MoveState::DRAFT && $move->quantity)
        );
    }

    public function updateName()
    {
        if (
            $this->exists
            && $this->isDirty('operation_type_id')
            && ! in_array($this->state, [OperationState::DONE, OperationState::CANCELED])
        ) {
            $this->name = null;

            $this->unsetRelation('operationType');
        }

        if (filled($this->name)) {
            return;
        }

        $this->name = SequenceService::nextFor(
            $this->operationType,
            '',
            $this->company_id,
            $this->operationType->sequenceDefaults(),
        );
    }

    public function updateChildrenNames(): void
    {
        foreach ($this->moves as $move) {
            $move->update(['name' => $this->name]);
        }

        foreach ($this->moveLines as $moveLine) {
            $moveLine->update(['name' => $this->name]);
        }
    }

    public function computeDeadline(): void
    {
        $deadlines = $this->moves->filter(fn ($m) => $m->deadline)->pluck('deadline');

        if ($deadlines->isEmpty()) {
            $this->deadline = null;

            return;
        }

        $this->deadline = $this->move_type === 'direct'
            ? $deadlines->min()
            : $deadlines->max();
    }

    public function computeScheduledAt(): void
    {
        $movesDates = $this->moves
            ->filter(fn ($move) => ! in_array($move->state, [MoveState::DONE, MoveState::CANCELED]))
            ->pluck('scheduled_at');

        $defaultDate = $this->scheduled_at ?: now();

        if ($this->move_type === 'direct') {
            $this->scheduled_at = $movesDates->min() ?? $defaultDate;
        } else {
            $this->scheduled_at = $movesDates->max() ?? $defaultDate;
        }
    }

    public function computeState()
    {
        if (in_array($this->state, [OperationState::DONE, OperationState::CANCELED])) {
            return;
        }

        if ($this->moves->isEmpty() || $this->moves->some(fn ($move) => $move->state === MoveState::DRAFT)) {
            $this->state = OperationState::DRAFT;
        } elseif ($this->moves->every(fn ($move) => $move->state === MoveState::CANCELED)) {
            $this->state = OperationState::CANCELED;
        } elseif ($this->moves->every(fn ($move) => in_array($move->state, [MoveState::CANCELED, MoveState::DONE]))) {
            $allDoneAreScraped = $this->moves->every(fn ($move) => $move->state === MoveState::DONE ? $move->is_scraped : true);

            $anyCancelNotScrapped = $this->moves->some(fn ($move) => $move->state === MoveState::CANCELED && ! $move->is_scraped);

            $this->state = ($allDoneAreScraped && $anyCancelNotScrapped)
                ? OperationState::CANCELED
                : OperationState::DONE;
        } elseif ($this->moves->every(fn ($move) => $move->state === MoveState::CONFIRMED)) {
            $this->state = OperationState::CONFIRMED;
        } elseif (
            $this->sourceLocation->bypassesReservation() &&
            $this->moves->every(fn (Move $move) => $move->procure_method === ProcureMethod::MAKE_TO_STOCK)
        ) {
            $this->state = OperationState::ASSIGNED;
        } else {
            $relevantMoveState = InventoryFacade::relevantMoveState($this->moves);

            $this->state = $relevantMoveState === MoveState::PARTIALLY_ASSIGNED
                ? OperationState::ASSIGNED
                : OperationState::from($relevantMoveState->value);
        }
    }

    public static function impactedBy(Collection $moves): Collection
    {
        $impacted = collect();

        $visited = collect();

        $frontier = $moves;

        while ($frontier->isNotEmpty()) {
            $next = collect();

            foreach ($frontier as $move) {
                if ($visited->contains('id', $move->id)) {
                    continue;
                }

                $visited->push($move);

                if ($move->operation_id) {
                    $impacted->push($move->operation);
                }

                $next = $next->merge($move->moveDestinations);
            }

            $frontier = $next->filter(fn (Move $move) => ! $visited->contains('id', $move->id));
        }

        return $impacted->unique('id');
    }

    public function sharedDestinationLocationId(Collection $moveLines): int|false|null
    {
        $locationIds = $moveLines->pluck('destination_location_id')->unique()->values();

        return $locationIds->count() > 1 ? false : $locationIds->first();
    }

    public function packageFullyMatched(Collection $moveLines, Package $package): bool
    {
        return $package->checkMoveLinesMapQuant(
            $moveLines->filter(fn (MoveLine $line) => $line->product->is_storable)
        );
    }

    public function companyConsistentFields(): array
    {
        return [
            'operation_type_id' => OperationType::class,
        ];
    }
}
