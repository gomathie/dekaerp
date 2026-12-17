<?php

namespace Systems365\WaterFactory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Inventory\Models\Lot;
use Systems365\Inventory\Models\LotQualityDecision;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

class QcResult extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected static string $parentCompanyModel = Lot::class;

    protected static string $parentCompanyKey = 'lot_id';

    protected $table = 'water_factory_qc_results';

    protected $fillable = [
        'company_id',
        'lot_id',
        'decision_id',
        'check_key',
        'result',
        'passed',
    ];

    protected function casts(): array
    {
        return [
            'passed' => 'boolean',
        ];
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(LotQualityDecision::class, 'decision_id');
    }
}
