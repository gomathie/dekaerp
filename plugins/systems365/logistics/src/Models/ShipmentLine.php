<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Logistics\Database\Factories\ShipmentLineFactory;
use Systems365\Logistics\Enums\LineType;
use Systems365\Logistics\Models\Concerns\InheritsParentCompany;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A cargo line of a shipment.
 */
class ShipmentLine extends Model
{
    use BelongsToCompany;
    use HasFactory, InheritsParentCompany;

    protected static string $parentCompanyModel = Shipment::class;

    protected static string $parentCompanyKey = 'shipment_id';

    protected $table = 'logistics_shipment_lines';

    protected $fillable = [
        'sort',
        'line_type',
        'product_id',
        'description',
        'quantity',
        'weight_kg',
        'length_cm',
        'width_cm',
        'height_cm',
        'volume_m3',
        'declared_value',
        'handling_instructions',
        'shipment_id',
        'package_type_id',
        'company_id',
    ];

    protected $casts = [
        'sort'           => 'integer',
        'line_type'      => LineType::class,
        'quantity'       => 'decimal:3',
        'weight_kg'      => 'decimal:3',
        'length_cm'      => 'decimal:2',
        'width_cm'       => 'decimal:2',
        'height_cm'      => 'decimal:2',
        'volume_m3'      => 'decimal:3',
        'declared_value' => 'decimal:4',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function packageType(): BelongsTo
    {
        return $this->belongsTo(PackageType::class);
    }

    /**
     * Over its package type's maximum weight per package (WP-20, O8)? The
     * one rule behind the form hint and the packing list mark.
     */
    public function exceedsPackageMaximum(): bool
    {
        return $this->packageType?->isExceededBy($this->weight_kg, $this->quantity) ?? false;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    protected static function newFactory(): ShipmentLineFactory
    {
        return ShipmentLineFactory::new();
    }
}
