<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A photo of a step (D-SOP-3: up to six per step, each with a caption).
 *
 * Its company is always its step's (InheritsParentCompany, read past the
 * scopes), never the session's. company_id and step_id are not fillable:
 * only ProcedureWriter attaches a photo, after checking the step. The path
 * is refused unless it has exactly the shape ProcedureFiles writes, here
 * on every save, so no path typed into a request is ever stored, whichever
 * code saves the row.
 */
class StepPhoto extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_step_photos';

    protected static string $parentCompanyModel = Step::class;

    protected static string $parentCompanyKey = 'step_id';

    protected $fillable = [
        'sort',
        'path',
        'caption',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (StepPhoto $photo): void {
            if ($photo->isDirty('path') && ! ProcedureFiles::isPath($photo->path, ProcedureFiles::PHOTO)) {
                throw ValidationException::withMessages([
                    'path' => __('procedures::procedures.files.path-not-stored'),
                ]);
            }
        });
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(Step::class);
    }
}
