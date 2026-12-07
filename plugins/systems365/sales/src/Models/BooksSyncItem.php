<?php

namespace Systems365\Sale\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One record waiting to be sent to, or already sent to, the company's other
 * accounting system. One row per company and record (see the migration).
 *
 * Not company-scoped on purpose, like BooksConnection: every read filters
 * company_id explicitly.
 */
class BooksSyncItem extends Model
{
    public const CUSTOMER = 'customer';

    public const INVOICE = 'invoice';

    public const PAYMENT = 'payment';

    public const EXPENSE = 'expense';

    /**
     * Sending order: a payment needs its invoice, an invoice its customer.
     */
    public const KINDS = [self::CUSTOMER, self::INVOICE, self::PAYMENT, self::EXPENSE];

    public const WAITING = 'waiting';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    public const SKIPPED = 'skipped';

    protected $table = 'sales_books_sync_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'company_id'  => 'integer',
            'record_id'   => 'integer',
            'attempts'    => 'integer',
            'version'     => 'integer',
            'next_try_at' => 'datetime',
            'sent_at'     => 'datetime',
        ];
    }
}
