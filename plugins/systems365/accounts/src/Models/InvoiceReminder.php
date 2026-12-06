<?php

namespace Systems365\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Systems365\Security\Models\User;
use Systems365\Support\Traits\BelongsToCompany;
use Systems365\Support\Traits\InheritsParentCompany;

class InvoiceReminder extends Model
{
    use BelongsToCompany, InheritsParentCompany;

    protected static string $parentCompanyModel = Move::class;

    protected static string $parentCompanyKey = 'move_id';

    protected $table = 'accounts_invoice_reminders';

    protected $fillable = ['company_id', 'move_id', 'user_id', 'kind', 'due_date', 'scheduled_on', 'deduplication_key', 'status'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'scheduled_on' => 'date', 'attempted_at' => 'datetime', 'sent_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Move::class, 'move_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
