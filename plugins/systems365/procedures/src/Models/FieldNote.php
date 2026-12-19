<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\NoteState;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A field note on a procedure step (plan 12 Task 7, D-SOP-8). Not a chatter
 * message: chatter is per record and would mix notes with history.
 *
 * Its company is always its procedure's (InheritsParentCompany, read past
 * the scopes), never the session's. Only the body is fillable: the
 * procedure, step, author, photo, state and handler are set by FieldNotes
 * after its guards, so a request can never move a note or mark it handled.
 * The photo path is refused on every save unless it has exactly the shape
 * ProcedureFiles writes for note photos.
 *
 * The body is user text: every screen prints it escaped.
 */
class FieldNote extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_field_notes';

    protected static string $parentCompanyModel = Procedure::class;

    protected static string $parentCompanyKey = 'procedure_id';

    protected $fillable = [
        'body',
    ];

    protected $attributes = [
        'state' => 'open',
    ];

    protected function casts(): array
    {
        return [
            'state'      => NoteState::class,
            'handled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FieldNote $note): void {
            if ($note->isDirty('photo_path')
                && $note->photo_path !== null
                && ! ProcedureFiles::isPath($note->photo_path, ProcedureFiles::NOTE_PHOTO)) {
                throw ValidationException::withMessages([
                    'photo' => __('procedures::procedures.files.path-not-stored'),
                ]);
            }
        });
    }

    public function isOpen(): bool
    {
        return $this->state === NoteState::OPEN;
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(Step::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by_id');
    }
}
