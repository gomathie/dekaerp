<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A top-level shelf of the library (D-SOP-2), such as "Vehicle installs" or
 * "Device setup". Every reader of the company reads every space (§4 Q3).
 */
class Space extends Model
{
    use BelongsToCompany;

    protected $table = 'procedures_spaces';

    protected $fillable = [
        'company_id',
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
}
