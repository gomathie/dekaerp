<?php

namespace Systems365\Support\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Platform-managed company SMS transport; options never leave encrypted storage. */
class CompanySmsProvider extends Model
{
    protected $table = 'support_company_sms_providers';

    protected $guarded = ['*'];

    protected $hidden = ['options'];

    protected function casts(): array
    {
        return [
            'options'        => 'encrypted:array',
            'is_active'      => 'boolean',
            'verified_at'    => 'datetime',
            'last_failed_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
