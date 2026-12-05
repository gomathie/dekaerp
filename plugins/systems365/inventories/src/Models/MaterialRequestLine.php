<?php

namespace Systems365\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Support\Exceptions\CrossCompanyException;
use Systems365\Support\Models\UOM;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

class MaterialRequestLine extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = MaterialRequest::class;

    protected static string $parentCompanyKey = 'material_request_id';

    protected $table = 'inventories_material_request_lines';

    /**
     * transfer_quantity and purchase_quantity are the approver's split.
     * MaterialRequests writes them. The form only asks for the product and
     * how many.
     */
    protected $fillable = [
        'material_request_id',
        'product_id',
        'quantity',
        'description',
    ];

    protected $casts = [
        'quantity'          => 'decimal:4',
        'transfer_quantity' => 'decimal:4',
        'purchase_quantity' => 'decimal:4',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(MaterialRequest::class, 'material_request_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UOM::class);
    }

    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (MaterialRequestLine $line): void {
            $parent = MaterialRequest::withoutGlobalScopes()->find($line->material_request_id);

            // The parent id is fillable so the form repeater can attach the
            // line. Without this check a crafted save files the line on
            // another company's request, and the company is then copied from
            // that request.
            if (! $parent || ! app(CompanyContext::class)->mayWriteTo($parent->company_id)) {
                throw CrossCompanyException::forCompany((int) ($parent->company_id ?? 0));
            }

            $product = Product::withoutGlobalScopes()->find($line->product_id);

            // The transfer and the purchase order use the product's own unit.
            // A second unit would need a conversion the approver did not confirm.
            if ($product && ($parent->state === MaterialRequestState::DRAFT || blank($line->uom_id))) {
                $line->uom_id = $product->uom_id;
            }

            if ($parent->state === MaterialRequestState::DRAFT) {
                return;
            }

            // A submitted request is a promise. Changing what was asked, or
            // adding a line, would let the transfer and the purchase order
            // disagree with the request that was approved.
            $asked = ['material_request_id', 'product_id', 'quantity', 'description'];

            if (! $line->exists || $line->isDirty($asked)) {
                throw ValidationException::withMessages([
                    'lines' => __('inventories::material-requests.errors.locked'),
                ]);
            }
        });
    }
}
