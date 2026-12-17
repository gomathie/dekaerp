<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Procedure\Database\Factories\SpaceFactory;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A top-level shelf of the library (D-SOP-2), such as "Vehicle installs" or
 * "Device setup". Every reader of the company reads every space (§4 Q3).
 *
 * company_id is not fillable (plan 14 Task 2 review): BelongsToCompany fills
 * it from the session on create, and anything that files a space under a
 * given company sets it explicitly. A request field must never move a space,
 * with its folders and procedures, under another tenant.
 */
class Space extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $table = 'procedures_spaces';

    protected $fillable = [
        'name',
        'icon',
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

    public function folders(): HasMany
    {
        return $this->hasMany(Folder::class);
    }

    protected static function newFactory(): SpaceFactory
    {
        return SpaceFactory::new();
    }
}
