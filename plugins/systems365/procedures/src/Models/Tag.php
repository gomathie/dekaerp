<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A procedure tag (D-SOP-5), such as "Hilux" or "2016–2020".
 *
 * Per company: unique (company_id, lower(name)) on PostgreSQL, like product
 * and contact tags per company, so "Hilux" and "hilux" are one tag and
 * two companies typing the same name keep two tags and a search in one never
 * reaches the other's procedures. company_id is not fillable; ProcedureWriter
 * sets it from the procedure's folder.
 */
class Tag extends Model
{
    use BelongsToCompany;

    protected $table = 'procedures_tags';

    protected $fillable = [
        'name',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function procedures(): BelongsToMany
    {
        return $this->belongsToMany(Procedure::class, 'procedures_procedure_tag', 'tag_id', 'procedure_id');
    }
}
