<?php

namespace Systems365\Logistics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Support\Models\Company;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * A driver write that arrived with a client id (plan 11 WF-12). The same
 * id returns the stored result. Money captured this way is never marked
 * verified.
 */
class OfflineSubmission extends Model
{
    use BelongsToCompany;

    protected $table = 'logistics_offline_submissions';

    protected $fillable = [
        'client_id',
        'kind',
        'payload_hash',
        'result',
        'state',
        'company_id',
    ];

    protected $casts = [
        'result' => 'array',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
