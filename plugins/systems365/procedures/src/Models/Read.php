<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * "I have read this" (plan 14 Task 8, D-SOP-9): one row per person,
 * procedure and version (unique). Takes the procedure's company. Written
 * only by Training::confirmRead(); nothing is fillable.
 */
class Read extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_reads';

    protected static string $parentCompanyModel = Procedure::class;

    protected static string $parentCompanyKey = 'procedure_id';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'read_at'        => 'datetime',
        ];
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
