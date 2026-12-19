<?php

namespace Systems365\Sale\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Systems365\Account\Models\FiscalPosition;
use Systems365\Product\Models\PriceList;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\PaymentTerm;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\ProcurementGroup;
use Systems365\Inventory\Models\Warehouse;
use Systems365\PluginManager\Package;
use Systems365\Sale\Database\Factories\OrderFactory;
use Systems365\Sale\Enums\InvoiceStatus;
use Systems365\Sale\Enums\OrderDeliveryStatus;
use Systems365\Sale\Enums\OrderState;
use Systems365\Sale\Enums\QuotationOutcome;
use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Security\Models\User;
use Systems365\Security\Traits\HasOwnershipScope;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Models\UtmCampaign;
use Systems365\Support\Models\UTMMedium;
use Systems365\Support\Models\UTMSource;
use Systems365\Support\Services\SequenceService;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\ChecksCompanyConsistency;
use Throwable;

class Order extends Model
{
    use BelongsToCompany;
    use ChecksCompanyConsistency;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity, HasOwnershipScope, SoftDeletes;

    public const ACTIVITY_PLAN_PLUGIN = 'sales';

    protected $table = 'sales_orders';

    protected $fillable = [
        'utm_source_id',
        'medium_id',
        'company_id',
        'partner_id',
        'journal_id',
        'partner_invoice_id',
        'partner_shipping_id',
        'fiscal_position_id',
        'sale_order_template_id',
        'payment_term_id',
        'currency_id',
        'user_id',
        'team_id',
        'creator_id',
        'campaign_id',
        'access_token',
        'name',
        'state',
        'outcome',
        'client_order_ref',
        'origin',
        'reference',
        'signed_by',
        'invoice_status',
        'validity_date',
        'note',
        'locked',
        'commitment_date',
        'date_order',
        'signed_on',
        'prepayment_percent',
        'require_signature',
        'require_payment',
        'currency_rate',
        'amount_untaxed',
        'amount_tax',
        'amount_total',
        'warehouse_id',
        'procurement_group_id',
    ];

    protected $casts = [
        'state'           => OrderState::class,
        'outcome'         => QuotationOutcome::class,
        'invoice_status'  => InvoiceStatus::class,
        'delivery_status' => OrderDeliveryStatus::class,
        'amount_tax'      => 'decimal:4',
        'amount_total'    => 'decimal:4',
        'amount_untaxed'  => 'decimal:4',
        'validity_date'   => 'date',
        // UF-043a (upstream #1716): ProcurementRequester calls subDays() on it;
        // as a string, confirming a quotation with a delivery date crashed.
        'commitment_date' => 'date',
        'date_order'      => 'date',
        'signed_on'       => 'date',
        'locked'          => 'boolean',
    ];

    public function getLogAttributeLabels(): array
    {
        return [
            'state'               => __('sales::models/order.log-attributes.state'),
            'locked'              => __('sales::models/order.log-attributes.locked'),
            'amount_untaxed'      => __('sales::models/order.log-attributes.amount-untaxed'),
            'amount_total'        => __('sales::models/order.log-attributes.amount-total'),
            'partner.name'        => __('sales::models/order.log-attributes.partner'),
            'user.name'           => __('sales::models/order.log-attributes.sales-person'),
            'team.name'           => __('sales::models/order.log-attributes.sales-team'),
            'paymentTerm.name'    => __('sales::models/order.log-attributes.payment-term'),
            'fiscalPosition.name' => __('sales::models/order.log-attributes.fiscal-position'),
        ];
    }

    public function getModelTitle(): string
    {
        return match ($this->state) {
            OrderState::SALE => __('sales::models/order.titles.sales-order'),
            default          => __('sales::models/order.titles.quotation'),
        };
    }

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function partner()
    {
        // A deleted contact keeps its name on its old documents (UF-041, upstream
        // #1732/#1739); without it they showed no name and could not be printed.
        // Emails and SMS still refuse a deleted contact.
        return $this->belongsTo(Partner::class)->withTrashed();
    }

    public function getQtyToInvoiceAttribute()
    {
        return $this->lines->sum('qty_to_invoice');
    }

    public function campaign()
    {
        return $this->belongsTo(UtmCampaign::class, 'campaign_id');
    }

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }

    public function accountMoves(): BelongsToMany
    {
        return $this->belongsToMany(Move::class, 'sales_order_invoices', 'order_id', 'move_id');
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'sales_order_invoices', 'order_id', 'move_id');
    }

    public function partnerInvoice()
    {
        return $this->belongsTo(Partner::class, 'partner_invoice_id')->withTrashed();
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'sales_order_tags', 'order_id', 'tag_id');
    }

    public function partnerShipping()
    {
        return $this->belongsTo(Partner::class, 'partner_shipping_id')->withTrashed();
    }

    public function fiscalPosition()
    {
        return $this->belongsTo(FiscalPosition::class);
    }

    public function paymentTerm()
    {
        return $this->belongsTo(PaymentTerm::class);
    }

    /**
     * The customer's list that priced this document (plan 09 PL-D8).
     * Not fillable: only the form stamps it after save.
     */
    public function priceList()
    {
        return $this->belongsTo(PriceList::class, 'price_list_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function utmSource()
    {
        return $this->belongsTo(UTMSource::class, 'utm_source_id');
    }

    public function medium()
    {
        return $this->belongsTo(UTMMedium::class);
    }

    public function lines()
    {
        return $this->hasMany(OrderLine::class, 'order_id');
    }

    public function optionalLines()
    {
        return $this->hasMany(OrderOption::class, 'order_id');
    }

    public function quotationTemplate()
    {
        return $this->belongsTo(OrderTemplate::class, 'sale_order_template_id');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function procurementGroup(): BelongsTo
    {
        return $this->belongsTo(ProcurementGroup::class, 'procurement_group_id');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class, 'sale_order_id');
    }

    public function updateName()
    {
        if (filled($this->name)) {
            return;
        }

        $this->name = SequenceService::next('sales.order', $this->company_id, static::sequenceDefaults());
    }

    /**
     * The one description of the quotation and sales order counter, for
     * every place that makes or reads it (the seeder, the Zoho import).
     * SO-260012 (owner, 2026-12-07); SO-00012 until then.
     *
     * @return array<string, mixed>
     */
    public static function sequenceDefaults(): array
    {
        return [
            'name' => 'Sales Order',
            ...SequenceService::modernFormat('SO', followsCompanyRestart: true),
            'initial_from' => static::withoutGlobalScopes(),
        ];
    }

    public function handleOrderCreation()
    {
        $authUser = Auth::user();

        $this->creator_id ??= $authUser->id;
        $this->user_id ??= $authUser->id;
        $this->company_id ??= current_company_id();

        $this->state ??= OrderState::DRAFT;

        if ($this->partner_id) {
            // The order's partner is the parent data for these defaults; a
            // scoped hook read would silently replace it with null for a
            // cross-company import and leave the order half-addressed.
            $partner = Partner::withoutGlobalScopes()->find($this->partner_id);

            $this->partner_shipping_id ??= $partner?->id;
            $this->partner_invoice_id ??= $partner?->id;
            $this->partner_id ??= $partner?->id;
        }
    }

    /**
     * UF-044j (upstream #1802): changing the customer of a saved quotation
     * kept the first customer's delivery and invoice addresses, so the
     * goods and the invoice went to the wrong customer. While the quotation
     * is still a draft or sent, both follow the new customer unless the same
     * save sets them. A confirmed or cancelled order keeps its addresses.
     */
    public function resetAddressesForNewCustomer(): void
    {
        if (! $this->exists || ! $this->isDirty('partner_id') || ! $this->partner_id) {
            return;
        }

        $state = $this->state instanceof OrderState ? $this->state : OrderState::tryFrom((string) $this->state);

        if (! in_array($state, [OrderState::DRAFT, OrderState::SENT], true)) {
            return;
        }

        // The customer is the parent data here; a scoped read in this hook
        // would return null for an actor outside its company and blank both
        // addresses (AGENTS.md: never read a parent through a scoped relation).
        $partnerId = Partner::withoutGlobalScopes()->whereKey($this->partner_id)->value('id');

        if (! $this->isDirty('partner_shipping_id')) {
            $this->partner_shipping_id = $partnerId;
        }

        if (! $this->isDirty('partner_invoice_id')) {
            $this->partner_invoice_id = $partnerId;
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            $order->handleOrderCreation();

            $order->computeWarehouseId();
        });

        static::saving(function ($order) {
            // A confirmed rate (MC-2b) belongs to the currency it was confirmed
            // for: changing the currency without a new rate drops it, so one
            // currency's rate never prices another. OrderCalculator then takes
            // the day's rate, as for every order.
            if ($order->currency_rate_source === Move::RATE_MANUAL
                && $order->exists
                && $order->isDirty('currency_id')
                && ! $order->isDirty('currency_rate')) {
                $order->currency_rate_source = null;
                $order->currency_rate_confirmed_by = null;
            }

            $order->resetAddressesForNewCustomer();

            $order->updateName();

            $order->lines->each->update(['state' => $order->state]);
        });

        static::created(function ($order) {
            $order->update(['name' => $order->name]);
        });
    }

    public function getChatterResourceUrl(): string
    {
        $resource = $this->state === OrderState::SALE
            ? OrderResource::class
            : QuotationResource::class;

        try {
            return $resource::getUrl('view', ['record' => $this->getKey()], panel: 'admin');
        } catch (Throwable $e) {
            return '';
        }
    }

    public function computeWarehouseId()
    {
        if (! Package::isPluginInstalled('inventories')) {
            return;
        }

        $this->warehouse_id ??= Warehouse::where('company_id', $this->company_id)->first()?->id;
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function companyConsistentFields(): array
    {
        return [
            'warehouse_id'       => Warehouse::class,
            'fiscal_position_id' => FiscalPosition::class,
            'payment_term_id'    => PaymentTerm::class,
            'journal_id'         => Journal::class,
        ];
    }
}
