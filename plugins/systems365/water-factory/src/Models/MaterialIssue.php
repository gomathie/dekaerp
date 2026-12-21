<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Product;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * Film rolls or outer bags the office handed to the floor for a shift (plan 13 GF-3).
 *
 * Written only by MaterialCheck; the stock moved through the linked internal
 * transfer, so the row is never edited afterwards.
 */
class MaterialIssue extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'water_factory_material_issues';

    protected $guarded = ['*'];

    protected static string $parentCompanyModel = Shift::class;

    protected static string $parentCompanyKey = 'shift_id';

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:4',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }
}
