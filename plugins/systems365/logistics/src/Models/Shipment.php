<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Systems365\Account\Models\Incoterm;
use Systems365\Account\Models\Move;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Logistics\Database\Factories\ShipmentFactory;
use Systems365\Logistics\Enums\ShipmentPriority;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Enums\TransportMode;
use Systems365\Logistics\Support\LogisticsSequences;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * The customer's logistics job. State changes go through ShipmentWorkflow (WP-2),
 * never by assigning `state` directly.
 */
class Shipment extends Model
{
    use BelongsToCompany;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity, SoftDeletes;

    protected $table = 'logistics_shipments';

    /**
     * Mirrors the column defaults in the shipments migration.
     *
     * Postgres fills these in on insert, but the model in memory does not know
     * that, so a shipment created without them reads back null until it is
     * reloaded - `$shipment->state` on the record ShipmentFromOrder just
     * returned would be null rather than DRAFT, and any `->state->value` on it
     * a fatal error. Same trap as `users.is_active`. Keep this list in step
     * with the migration.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'transport_mode'   => 'road',
        'priority'         => 'normal',
        'state'            => 'draft',
        'is_fragile'       => false,
        'is_hazardous'     => false,
        'is_opening'       => false,
        'is_confidential'  => false,
        'total_packages'   => 0,
        'total_weight_kg'  => 0,
        'total_volume_m3'  => 0,
    ];

    protected $fillable = [
        'name',
        'customer_reference',
        'transport_mode',
        'priority',
        'state',
        'origin_label',
        'destination_label',
        'planned_pickup_at',
        'actual_pickup_at',
        'expected_delivery_at',
        'actual_delivery_at',
        'declared_value',
        'is_fragile',
        'is_hazardous',
        'instructions',
        'carrier_reference',
        'waybill_no',
        'is_opening',
        'is_confidential',
        'confidential_description',
        'total_packages',
        'total_weight_kg',
        'total_volume_m3',
        'sale_order_id',
        // WP-17: the Inventory delivery this shipment was made from.
        'inventory_operation_id',
        'customer_id',
        'pickup_address_id',
        'delivery_address_id',
        'carrier_id',
        'service_type_id',
        'currency_id',
        'dispatcher_id',
        'consignor_partner_id',
        // return_of_id is deliberately not fillable: only
        // ShipmentWorkflow::createReturn() links a return to its original.
        'incoterm_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'transport_mode'       => TransportMode::class,
        'priority'             => ShipmentPriority::class,
        'state'                => ShipmentState::class,
        'planned_pickup_at'    => 'datetime',
        'actual_pickup_at'     => 'datetime',
        'expected_delivery_at' => 'datetime',
        'actual_delivery_at'   => 'datetime',
        'declared_value'       => 'decimal:4',
        'is_fragile'           => 'boolean',
        'is_hazardous'         => 'boolean',
        'is_opening'           => 'boolean',
        'is_confidential'      => 'boolean',
        'total_packages'       => 'integer',
        'total_weight_kg'      => 'decimal:3',
        'total_volume_m3'      => 'decimal:3',
    ];

    public string $recordTitleAttribute = 'name';

    public function getModelTitle(): string
    {
        return __('logistics::models/shipment.title');
    }

    protected function getLogAttributeLabels(): array
    {
        return [
            'state'                => __('logistics::models/shipment.log-attributes.state'),
            'customer.name'        => __('logistics::models/shipment.log-attributes.customer'),
            'customer_reference'   => __('logistics::models/shipment.log-attributes.customer-reference'),
            'planned_pickup_at'    => __('logistics::models/shipment.log-attributes.planned-pickup-at'),
            'expected_delivery_at' => __('logistics::models/shipment.log-attributes.expected-delivery-at'),
            'dispatcher.name'      => __('logistics::models/shipment.log-attributes.dispatcher'),
            'carrier.name'         => __('logistics::models/shipment.log-attributes.carrier'),
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function consignor(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'consignor_partner_id');
    }

    public function pickupAddress(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'pickup_address_id');
    }

    public function deliveryAddress(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'delivery_address_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'carrier_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatcher_id');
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
     * WP-24: the shipment whose goods this return brings back.
     */
    public function returnOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'return_of_id');
    }

    /**
     * WP-24: return shipments made from this one.
     */
    public function returns(): HasMany
    {
        return $this->hasMany(self::class, 'return_of_id');
    }

    /**
     * WP-24 (§6b O12): delivery terms of a cross-border job, from accounts'
     * shared incoterms list.
     */
    public function incoterm(): BelongsTo
    {
        return $this->belongsTo(Incoterm::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ShipmentLine::class)->orderBy('sort');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(Stop::class)->orderBy('sequence');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('occurred_at');
    }

    public function deliveryProofs(): HasMany
    {
        return $this->hasMany(DeliveryProof::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(ShipmentCharge::class)->orderBy('sort');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class, 'logistics_trip_shipments', 'shipment_id', 'trip_id')
            ->withPivot('leg_sequence');
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Move::class, 'logistics_shipment_invoices', 'shipment_id', 'move_id');
    }

    protected static function newFactory(): ShipmentFactory
    {
        return ShipmentFactory::new();
    }

    protected static function booted(): void
    {
        // Runs after BelongsToCompany has set company_id (traits boot first).
        static::creating(function (self $shipment): void {
            $shipment->creator_id ??= Auth::id();

            if (blank($shipment->name) && $shipment->company_id) {
                $shipment->name = LogisticsSequences::next(LogisticsSequences::SHIPMENT, (int) $shipment->company_id);
            }
        });
    }
}
