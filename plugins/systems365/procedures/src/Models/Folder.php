<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 */
class Folder extends Model
{
    use BelongsToCompany;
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
}
