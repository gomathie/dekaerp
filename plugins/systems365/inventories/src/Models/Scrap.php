<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Inventory\Database\Factories\ScrapFactory;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ScrapState;
use Systems365\Inventory\Models\Concerns\ChecksCrossCompanyTransfer;
use Systems365\Inventory\Services\LotQuality;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\UOM;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Traits\BelongsToCompany;

class Scrap extends Model
{
    use BelongsToCompany;
    use ChecksCrossCompanyTransfer;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity;

    public const ACTIVITY_PLAN_PLUGIN = 'inventories';

    protected $table = 'inventories_scraps';

    protected $fillable = [
        'name',
        'origin',
        'state',
        'qty',
        'should_replenish',
        'closed_at',
        'product_id',
        'uom_id',
        'lot_id',
        'package_id',
        'partner_id',
        'operation_id',
        'source_location_id',
        'destination_location_id',
        'company_id',
        'creator_id',
    ];

    public function getModelTitle(): string
    {
        return __('inventories::models/scrap.title');
    }

    protected function getLogAttributeLabels(): array
    {
        return [
            'name'                                      => __('inventories::models/scrap.log-attributes.name'),
            'origin'                                    => __('inventories::models/scrap.log-attributes.origin'),
            'state'                                     => __('inventories::models/scrap.log-attributes.state'),
            'qty'                                       => __('inventories::models/scrap.log-attributes.qty'),
            'should_replenish'                          => __('inventories::models/scrap.log-attributes.should_replenish'),
            'closed_at'                                 => __('inventories::models/scrap.log-attributes.closed_at'),
            'product.name'                              => __('inventories::models/scrap.log-attributes.product'),
            'uom.name'                                  => __('inventories::models/scrap.log-attributes.uom'),
            'lot.name'                                  => __('inventories::models/scrap.log-attributes.lot'),
            'package.name'                              => __('inventories::models/scrap.log-attributes.package'),
            'partner.name'                              => __('inventories::models/scrap.log-attributes.partner'),
            'operation.name'                            => __('inventories::models/scrap.log-attributes.operation'),
            'sourceLocation.full_name'                  => __('inventories::models/scrap.log-attributes.source-location'),
            'destinationLocation.full_name'             => __('inventories::models/scrap.log-attributes.destination-location'),
            'company.name'                              => __('inventories::models/scrap.log-attributes.company'),
            'creator.name'                              => __('inventories::models/scrap.log-attributes.creator'),
        ];
    }

    protected $casts = [
        'state'            => ScrapState::class,
        'should_replenish' => 'boolean',
        'closed_at'        => 'datetime',
        'qty'              => 'decimal:4',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UOM::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function sourceLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function destinationLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'inventories_scrap_tags', 'scrap_id', 'tag_id');
    }

    public function moves(): HasMany
    {
        return $this->hasMany(Move::class);
    }

    public function moveLines(): HasManyThrough
    {
        return $this->hasManyThrough(MoveLine::class, Move::class);
    }

    public function updateName()
    {
        if (filled($this->name)) {
            return;
        }

        $this->name = SequenceService::next('inventories.scrap', $this->company_id, [
            'name' => 'Scrap',
            ...SequenceService::modernFormat('SP', followsCompanyRestart: true),
            'initial_from' => static::withoutGlobalScopes(),
        ]);
    }

    protected static function newFactory(): ScrapFactory
    {
        return ScrapFactory::new();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($scrap) {
            $scrap->creator_id ??= Auth::id();
        });

        static::saving(function ($scrap) {
            $scrap->updateName();
        });
    }

    public function validate()
    {
        return DB::transaction(fn () => $this->validateLocked());
    }

    protected function validateLocked(): bool
    {
        // A second click or request on the same scrap must not take the stock
        // twice: the row lock queues it, and the state read after it sees DONE.
        $currentState = static::withoutGlobalScopes()->whereKey($this->getKey())->lockForUpdate()->value('state');

        if ($currentState === ScrapState::DONE) {
            return true;
        }

        $baseQty = $this->uom && $this->product?->uom
            ? $this->uom->computeQuantity($this->qty, $this->product->uom, false)
            : $this->qty;

        // UF-044g (upstream #1787): the quant is locked before it is read, so a
        // reservation made at the same moment waits for this scrap instead of
        // planning on stock that is about to leave.
        $locationQuantity = ProductQuantity::where('location_id', $this->source_location_id)
            ->where('product_id', $this->product_id)
            ->where('package_id', $this->package_id ?? null)
            ->where('lot_id', $this->lot_id ?? null)
            ->lockForUpdate()
            ->first();

        if (! $locationQuantity || $locationQuantity->quantity < $baseQty) {
            return false;
        }

        // WF-2: a held lot cannot be scrapped. A rejected lot can: that is
        // how QC takes failed stock off the shelf. Lots in none/released
        // keep today's scrap behaviour.
        if ($this->lot_id) {
            $lot = Lot::withoutGlobalScopes()->find($this->lot_id);
            app(LotQuality::class)->assertMayLeave($lot, scrap: true);
        }

        $locationQuantity->update([
            'quantity' => $locationQuantity->quantity - $baseQty,
        ]);

        $destinationQuantity = ProductQuantity::where('product_id', $this->product_id)
            ->where('location_id', $this->destination_location_id)
            ->first();

        if ($destinationQuantity) {
            $destinationQuantity->update([
                'quantity' => $destinationQuantity->quantity + $baseQty,
            ]);
        } else {
            ProductQuantity::create([
                'product_id'  => $this->product_id,
                'location_id' => $this->destination_location_id,
                'quantity'    => $baseQty,
                'company_id'  => $this->destinationLocation->company_id,
            ]);
        }

        $this->update([
            'state'     => ScrapState::DONE,
            'closed_at' => now(),
        ]);

        $moveValues = $this->getInventoryMoveValues();

        $move = Move::create($moveValues);

        $line = null;

        foreach ($moveValues['lines'] as $lineValues) {
            $line = MoveLine::create(array_merge($lineValues, [
                'move_id' => $move->id,
            ]));
        }

        // UF-044g (upstream #1787, PR #1852): the scrap ignored what deliveries
        // had reserved, so a delivery still showed "ready" for stock that was
        // gone and validated it into negative stock. What is now reserved
        // beyond what is left is taken back from the competing reservations
        // (the same rule a picked line uses), and those moves re-reserve what
        // they can, dropping to partially available.
        //
        // Scrapping the last of the stock empties the quant, and
        // ProductQuantity::purgeEmpty() deletes an empty one with nothing
        // reserved. fresh() answers null then: there is no reservation to give
        // back. refresh() threw, so the whole stock could not be scrapped.
        $locationQuantity = $locationQuantity->fresh();

        if (! $locationQuantity) {
            return true;
        }

        $overReserved = $locationQuantity->reserved_quantity - $locationQuantity->quantity;

        // Compared at the product unit's rounding: a float leftover such as
        // 0.30000000000000004 must not release and re-reserve a delivery.
        if ($line && float_compare($overReserved, 0, precisionRounding: $this->product->uom->rounding) > 0) {
            $line->releaseCompetingReservations(
                product: $this->product,
                location: $this->sourceLocation,
                quantity: $overReserved,
                lot: $this->lot,
                package: $this->package,
            );
        }

        return true;
    }

    public function getInventoryMoveValues()
    {
        return [
            'name'                    => $this->name,
            'state'                   => MoveState::DONE,
            'quantity'                => $this->qty,
            'product_uom_qty'         => $this->uom->computeQuantity($this->qty, $this->product->uom),
            'is_picked'               => true,
            'product_id'              => $this->product_id,
            'uom_id'                  => $this->uom_id,
            'source_location_id'      => $this->source_location_id,
            'destination_location_id' => $this->destination_location_id,
            'company_id'              => $this->company->id ?? current_company_id(),
            'scrap_id'                => $this->id,
            'lines'                   => [[
                'reference'               => $this->name,
                'qty'                     => $this->qty,
                'uom_qty'                 => $this->uom->computeQuantity($this->qty, $this->product->uom),
                'product_id'              => $this->product_id,
                'uom_id'                  => $this->uom_id,
                'source_location_id'      => $this->source_location_id,
                'destination_location_id' => $this->destination_location_id,
                'lot_id'                  => $this->lot_id,
                'package_id'              => $this->package_id,
                'company_id'              => $this->company->id ?? current_company_id(),
            ]],
        ];
    }
}
