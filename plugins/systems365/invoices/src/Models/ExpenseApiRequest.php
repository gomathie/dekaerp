<?php

namespace Systems365\Invoice\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One Idempotency-Key of an expense recorded through the API. Not company
 * scoped on purpose: the controller always filters by the request's company
 * explicitly, and nothing here is ever listed or shown.
 */
class ExpenseApiRequest extends Model
{
    protected $table = 'invoices_expense_api_requests';

    protected $guarded = ['*'];
}
