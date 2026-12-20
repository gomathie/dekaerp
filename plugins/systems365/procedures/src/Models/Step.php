<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Procedure\Database\Factories\StepFactory;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One step of a procedure (D-SOP-3): a title, text lines and an optional
 * command, plain text shown with a Copy button and kept exactly as typed.
 *
 * Its company is always its procedure's (InheritsParentCompany), never the
 * session's. company_id and procedure_id are not fillable: only
 * ProcedureWriter attaches a step, after checking the procedure.
 */
class Step extends Model
{
    use BelongsToCompany;
    use HasFactory;
    use InheritsParentCompany;

    protected $table = 'procedures_steps';

    protected static string $parentCompanyModel = Procedure::class;

    protected static string $parentCompanyKey = 'procedure_id';

    protected $fillable = [
        'sort',
        'title',
        'body',
        'command',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(StepPhoto::class)->orderBy('sort')->orderBy('id');
    }

    protected static function newFactory(): StepFactory
    {
        return StepFactory::new();
    }
}
