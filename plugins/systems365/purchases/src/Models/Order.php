<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Systems365\Account\Models\FiscalPosition;
use Systems365\Account\Models\Incoterm;
use Systems365\Account\Models\Partner;
use Systems365\Account\Models\PaymentTerm;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Inventory\Models\OperationType;
use Systems365\Inventory\Models\ProcurementGroup;
use Systems365\Inventory\Models\Receipt;
use Systems365\Purchase\Database\Factories\OrderFactory;
use Systems365\Purchase\Enums\OrderInvoiceStatus;
use Systems365\Purchase\Enums\OrderReceiptStatus;
use Systems365\Purchase\Enums\OrderState;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;
use Systems365\Security\Models\User;
use Systems365\Security\Traits\HasOwnershipScope;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\ChecksCompanyConsistency;
use Throwable;

class Order extends Model
{
    use BelongsToCompany;
    use ChecksCompanyConsistency;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity, HasOwnershipScope;

    public const ACTIVITY_PLAN_PLUGIN = 'purchases';

    protected $table = 'purchases_orders';

    protected $fillable = [
        'name',
        'description',
        'priority',
        'origin',
        'partner_reference',
        'state',
        'invoice_status',
        'receipt_status',
        'untaxed_amount',
        'tax_amount',
        'total_amount',
        'total_cc_amount',
        'currency_rate',
        'mail_reminder_confirmed',
        'mail_reception_confirmed',
        'mail_reception_declined',
        'invoice_count',
        'ordered_at',
        'approved_at',
        'planned_at',
        'calendar_start_at',
        'incoterm_location',
        'effective_date',
        'report_grids',
        'requisition_id',
        'purchases_group_id',
        'partner_id',
        'currency_id',
        'fiscal_position_id',
        'payment_term_id',
        'incoterm_id',
        'user_id',
        'company_id',
        'creator_id',
        'operation_type_id',
        'destination_address_id',
        'procurement_group_id',
    ];

    protected $casts = [
        'state'                    => OrderState::class,
        'invoice_status'           => OrderInvoiceStatus::class,
        'receipt_status'           => OrderReceiptStatus::class,
        'mail_reminder_confirmed'  => 'boolean',
        'mail_reception_confirmed' => 'boolean',
        'mail_reception_declined'  => 'boolean',
        'report_grids'             => 'boolean',
        'ordered_at'               => 'datetime',
        'approved_at'              => 'datetime',
        'planned_at'               => 'datetime',
        'calendar_start_at'        => 'datetime',
        'effective_date'           => 'datetime',
        'untaxed_amount'           => 'decimal:4',
    ];

    public function getModelTitle(): string
    {
        return match ($this->state) {
            OrderState::PURCHASE, OrderState::DONE => __('purchases::models/order.titles.purchase-order'),
            default                                => __('purchases::models/order.titles.quotation'),
        };
    }

    public function getLogAttributeLabels(): array
    {
        return [
            'state'             => __('purchases::models/order.log-attributes.state'),
            'untaxed_amount'    => __('purchases::models/order.log-attributes.untaxed-amount'),
            'partner_reference' => __('purchases::models/order.log-attributes.partner-reference'),
            'origin'            => __('purchases::models/order.log-attributes.origin'),
            'partner.name'      => __('purchases::models/order.log-attributes.partner'),
            'user.name'         => __('purchases::models/order.log-attributes.buyer'),
            'paymentTerm.name'  => __('purchases::models/order.log-attributes.payment-term'),
            'fiscalPosition'    => __('purchases::models/order.log-attributes.fiscal-position'),
        ];
    }

    public function getQtyToInvoiceAttribute()
    {
        return $this->lines->sum('qty_to_invoice');
    }

    /**
     * Confirmed orders whose goods are not all in. One rule for the "To
     * receive" tab, the purchases headline and Ask DEKA (2026-12-10): it was
     * written out twice already, and copies drift.
     */
    public function scopeAwaitingGoods(Builder $query): Builder
    {
        return $query
            ->whereIn($query->qualifyColumn('state'), [OrderState::PURCHASE->value, OrderState::DONE->value])
            ->whereIn($query->qualifyColumn('receipt_status'), [OrderReceiptStatus::PENDING->value, OrderReceiptStatus::PARTIAL->value]);
    }

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class)->withTrashed();
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(OrderGroup::class);
    }

    public function partner(): BelongsTo
    {
        // A deleted contact keeps its name on its old documents (UF-041, upstream
        // #1732/#1739); without it they showed no name and could not be printed.
        // Emails and SMS still refuse a deleted contact.
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    public function fiscalPosition(): BelongsTo
    {
        return $this->belongsTo(FiscalPosition::class);
    }

    public function paymentTerm(): BelongsTo
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    public function incoterm(): BelongsTo
    {
        return $this->belongsTo(Incoterm::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destinationAddress(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'destination_address_id')->withTrashed();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class, 'order_id')->orderBy('id');
    }

    public function accountMoves(): BelongsToMany
    {
        return $this->belongsToMany(AccountMove::class, 'purchases_order_account_moves', 'order_id', 'move_id');
    }

    public function bills(): BelongsToMany
    {
        return $this->belongsToMany(Bill::class, 'purchases_order_account_moves', 'order_id', 'move_id');
    }

    public function operationType(): BelongsTo
    {
        return $this->belongsTo(OperationType::class, 'operation_type_id');
    }

    public function operations(): BelongsToMany
    {
        return $this->belongsToMany(Receipt::class, 'purchases_order_operations', 'purchase_order_id', 'inventory_operation_id');
    }

    public function procurementGroup(): BelongsTo
    {
        return $this->belongsTo(ProcurementGroup::class, 'procurement_group_id');
    }

    public function getChatterResourceUrl(): string
    {
        $resource = in_array($this->state, [OrderState::PURCHASE, OrderState::DONE])
            ? PurchaseOrderResource::class
            : QuotationResource::class;

        try {
            return $resource::getUrl('view', ['record' => $this->getKey()], panel: 'admin');
        } catch (Throwable $e) {
            return '';
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            $order->creator_id ??= Auth::id();

            $order->calendar_start_at ??= $order->ordered_at;

            $order->state ??= OrderState::DRAFT;
        });

        static::saving(function ($order) {
            $order->updateName();
        });

        static::created(function ($order) {
            $order->update(['name' => $order->name]);
        });
    }

    public function updateName()
    {
        if (filled($this->name)) {
            return;
        }

        $this->name = SequenceService::next('purchases.order', $this->company_id, static::sequenceDefaults());
    }

    /**
     * The one description of the purchase order counter, for every place
     * that makes it (the seeder, material requests). PO-260012 (owner,
     * 2026-12-07); PO-00012 until then.
     *
     * @return array<string, mixed>
     */
    public static function sequenceDefaults(): array
    {
        return [
            'name' => 'Purchase Order',
            ...SequenceService::modernFormat('PO', followsCompanyRestart: true),
            'initial_from' => static::withoutGlobalScopes(),
        ];
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function companyConsistentFields(): array
    {
        return [
            'fiscal_position_id' => FiscalPosition::class,
            'payment_term_id'    => PaymentTerm::class,
            'operation_type_id'  => OperationType::class,
            'requisition_id'     => Requisition::class,
        ];
    }
}
