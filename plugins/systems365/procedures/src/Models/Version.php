<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * One published version of a procedure (plan 14 Task 4, D-SOP-4): what
 * readers see, as it was when it was published.
 *
 * Immutable. Only Publisher::publish() creates one; nothing updates or
 * deletes one (the updating and deleting hooks throw). Restore copies a
 * snapshot into the draft and leaves the version as it was. Why: the
 * history is how a wrong edit is undone, and Task 8 counts reads against a
 * version number; a version that could change would make both lie.
 *
 * Its company is always its procedure's (InheritsParentCompany), never the
 * session's. Nothing is fillable: the Publisher sets every column itself.
 *
 * snapshot = [
 *   'title', 'summary', 'difficulty', 'minutes', 'tools', 'safety_note',
 *   'tags' => string[], 'product_ids' => int[],
 *   'steps' => list<['id', 'sort', 'title', 'body', 'command',
 *   'photos' => list<['path', 'caption']>]>,
 * ]
 */
class Version extends Model
{
    use BelongsToCompany;
    use InheritsParentCompany;

    protected $table = 'procedures_versions';

    protected static string $parentCompanyModel = Procedure::class;

    protected static string $parentCompanyKey = 'procedure_id';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'number'       => 'integer',
            'snapshot'     => 'array',
            'published_at' => 'datetime',
            'asks_reread'  => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(__('procedures::procedures.versions.immutable'));
        });

        static::deleting(function (): void {
            throw new LogicException(__('procedures::procedures.versions.immutable'));
        });
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_id');
    }
}
