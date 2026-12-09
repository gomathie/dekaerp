<?php

namespace Systems365\Sale\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A company's link to its other accounting system (Zoho Books first).
 *
 * Not company-scoped on purpose: the sender is a queued job with nobody
 * signed in, and every read filters company_id explicitly (BooksSync).
 *
 * `options` holds the tokens. It is encrypted, hidden from arrays and JSON,
 * and never fillable from a form: only BooksSync writes it.
 */
class BooksConnection extends Model
{
    public const PROVIDER_ZOHO = 'zoho_books';

    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const BROKEN = 'broken';

    protected $table = 'sales_books_connections';

    // Nothing is mass-assignable: BooksSync sets every field with forceFill.
    protected $guarded = ['*'];

    protected $hidden = ['options'];

    protected function casts(): array
    {
        return [
            'company_id'   => 'integer',
            'options'      => 'encrypted:array',
            'starts_on'    => 'date',
            'paused_until' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function isPaused(): bool
    {
        return $this->paused_until !== null && $this->paused_until->isFuture();
    }
}
