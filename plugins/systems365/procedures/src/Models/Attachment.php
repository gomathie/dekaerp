<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A file attached to a procedure (D-SOP-10): a settings file, a wiring
 * diagram, a datasheet. Served only through the `procedures.attachment`
 * route, always as a download, never inline.
 *
 * Its company is always its procedure's (InheritsParentCompany, read past
 * the scopes), never the session's. company_id, procedure_id and
 * uploaded_by_id are not fillable: only ProcedureFiles::attach() makes one,
 * after checking the procedure and the person. The path is refused unless
 * it has exactly the shape ProcedureFiles writes, here on every save.
 */
class Attachment extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_attachments';

    protected static string $parentCompanyModel = Procedure::class;

    protected static string $parentCompanyKey = 'procedure_id';

    protected $fillable = [
        'path',
        'original_name',
        'size',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Attachment $attachment): void {
            if ($attachment->isDirty('path') && ! ProcedureFiles::isPath($attachment->path, ProcedureFiles::ATTACHMENT)) {
                throw ValidationException::withMessages([
                    'path' => __('procedures::procedures.files.path-not-stored'),
                ]);
            }
        });
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }
}
