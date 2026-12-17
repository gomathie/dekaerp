<?php

namespace Systems365\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Traits\BelongsToCompany;

/**
 * One GPS sync run of a company (Fleet plan T1/T5; D21). Written only by
 * Fleet\Services\TelematicsFleetSync, with counts and a safe error message,
 * never the platform's answer or a credential.
 */
class TelematicsRun extends Model
{
    use BelongsToCompany;

    public const KIND_FLEET = 'fleet';

    public const KIND_POSITIONS = 'positions';

    public const STATUS_RUNNING = 'running';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    protected $table = 'fleet_telematics_runs';

    protected $fillable = [
        'company_id',
        'kind',
        'provider',
        'status',
        'counts',
        'error_reason',
        'error_message',
        'started_by_id',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'counts'      => 'array',
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];
}
