<?php

namespace Systems365\Procedure\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A written procedure (plan 14, D-SOP-3).
 *
 * Task 1 declares only the class, so ProcedureResource can name it and
 * Shield generates the permission names the screens and ProceduresAccess
 * check. Its table, procedures_procedures, is created by Task 2's migration
 * 2026_12_18_000002; nothing reads or writes this model before then
 * (ProcedureResource refuses every visit).
 */
class Procedure extends Model
{
    use BelongsToCompany;

    protected $table = 'procedures_procedures';

    protected $fillable = [];
}
