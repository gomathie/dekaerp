<?php

namespace Webkul\CustomerMessage\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\CustomerMessage\Enums\Channel;
use Webkul\CustomerMessage\Enums\RecipientStatus;
use Webkul\Partner\Models\Partner;

/**
 * One customer and one channel of a message.
 *
 * Not BelongsToCompany: rows are written by the sending job, with no user,
 * and always read through their message. company_id is copied from the
 * message so a customer's history can be filtered by company.
 */
class Recipient extends Model
{
    protected $table = 'customer_messages_recipients';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status'  => RecipientStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class)->withoutGlobalScopes();
    }
}
