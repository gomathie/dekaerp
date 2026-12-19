<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Database\Factories\FolderFactory;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

/**
 * A folder inside a space, nested through parent_id (D-SOP-2).
 *
 * Its company is always its space's (InheritsParentCompany), never the
 * session's: a staff member working in another company, or a queued import,
 * must not file a folder under the wrong tenant. company_id is therefore not
 * fillable.
 *
 * A parent folder must be in the same space (and so the same company), and
 * a folder never sits inside itself or its own child: the library tree is
 * built by walking parent_id, and a loop or a parent in another space would
 * show one company's folder in another company's tree.
 */
class Folder extends Model
{
    use BelongsToCompany;
    use HasFactory;
    use InheritsParentCompany;

    protected $table = 'procedures_folders';

    protected static string $parentCompanyModel = Space::class;

    protected static string $parentCompanyKey = 'space_id';

    protected $fillable = [
        'space_id',
        'parent_id',
        'name',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    /**
     * Deepest nesting walked when looking for a loop; far beyond any real tree.
     */
    public const MAX_DEPTH = 50;

    protected static function booted(): void
    {
        static::saving(function (Folder $folder): void {
            if (! $folder->parent_id || (! $folder->isDirty('parent_id') && ! $folder->isDirty('space_id'))) {
                return;
            }

            // Past the scopes, by key: the actor may not see the parent's
            // company right now, and a scoped read would answer null.
            $parent = static::withoutGlobalScopes()->whereKey($folder->parent_id)->first(['id', 'space_id', 'parent_id']);

            if (! $parent || (int) $parent->space_id !== (int) $folder->space_id) {
                throw ValidationException::withMessages([
                    'parent_id' => __('procedures::procedures.folders.parent-not-in-space'),
                ]);
            }

            if (! $folder->exists) {
                return;
            }

            $seen = [];
            $current = $parent;

            for ($depth = 0; $current && $depth < static::MAX_DEPTH; $depth++) {
                if ((int) $current->id === (int) $folder->getKey() || isset($seen[(int) $current->id])) {
                    throw ValidationException::withMessages([
                        'parent_id' => __('procedures::procedures.folders.parent-loop'),
                    ]);
                }

                $seen[(int) $current->id] = true;

                $current = $current->parent_id
                    ? static::withoutGlobalScopes()->whereKey($current->parent_id)->first(['id', 'parent_id'])
                    : null;
            }
        });
    }

    /**
     * The folder and every folder below it, walked over the given folders
     * only (the caller passes one company's), with a seen list so a damaged
     * tree cannot loop. The one walker for the library's counts and filter
     * and for ProcedureSearch, so both agree on what "in this folder" means.
     *
     * @param  iterable<Folder>  $folders
     * @return list<int>
     */
    public static function subtreeIds(iterable $folders, int $rootId): array
    {
        $children = [];

        foreach ($folders as $folder) {
            $children[(int) $folder->parent_id][] = (int) $folder->id;
        }

        $ids = [];
        $queue = [$rootId];

        while ($queue !== []) {
            $id = array_shift($queue);

            if (isset($ids[$id])) {
                continue;
            }

            $ids[$id] = true;

            foreach ($children[$id] ?? [] as $childId) {
                $queue[] = $childId;
            }
        }

        return array_keys($ids);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(Procedure::class);
    }

    protected static function newFactory(): FolderFactory
    {
        return FolderFactory::new();
    }
}
