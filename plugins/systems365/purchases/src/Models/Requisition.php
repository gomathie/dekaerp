<?php

namespace Systems365\Purchase\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Systems365\Chatter\Traits\HasChatter;
use Systems365\Chatter\Traits\HasLogActivity;
use Systems365\Field\Traits\HasCustomFields;
use Systems365\Partner\Models\Partner;
use Systems365\Purchase\Database\Factories\RequisitionFactory;
use Systems365\Purchase\Enums\RequisitionState;
use Systems365\Purchase\Enums\RequisitionType;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Models\Currency;
use Systems365\Support\Traits\BelongsToCompany;

class Requisition extends Model
{
    use BelongsToCompany;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity, SoftDeletes;

    public const ACTIVITY_PLAN_PLUGIN = 'purchases';

    protected $table = 'purchases_requisitions';

    protected $fillable = [
        'name',
        'type',
        'state',
        'reference',
        'starts_at',
        'ends_at',
        'description',
        'currency_id',
        'partner_id',
        'user_id',
        'company_id',
        'creator_id',
    ];

    protected $casts = [
        'state' => RequisitionState::class,
        'type'  => RequisitionType::class,
    ];

    public function getLogAttributeLabels(): array
    {
        return [
            'state'        => trans('purchases::models/requisition.log-attributes.state'),
            'reference'    => trans('purchases::models/requisition.log-attributes.reference'),
            'starts_at'    => trans('purchases::models/requisition.log-attributes.starts_at'),
            'ends_at'      => trans('purchases::models/requisition.log-attributes.ends_at'),
            'partner.name' => trans('purchases::models/requisition.log-attributes.partner'),
            'user.name'    => trans('purchases::models/requisition.log-attributes.buyer'),
        ];
    }

    public function getModelTitle(): string
    {
        return __('purchases::models/requisition.title');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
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

    public function lines(): HasMany
    {
        return $this->hasMany(RequisitionLine::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function updateName()
    {
        if ($this->type == RequisitionType::BLANKET_ORDER) {
            $this->name = 'BO/'.$this->id;
        } else {
            $this->name = 'PT/'.$this->id;
        }
    }

    protected static function newFactory(): RequisitionFactory
    {
        return RequisitionFactory::new();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($requisition) {
            $requisition->creator_id ??= Auth::id();

            $requisition->state ??= RequisitionState::DRAFT;
        });

        static::saving(function ($requisition) {
            $requisition->updateName();
        });

        static::created(function ($requisition) {
            $requisition->update(['name' => $requisition->name]);
        });
    }
}
