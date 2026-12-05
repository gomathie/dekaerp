<?php

namespace Systems365\CustomerMessage\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A customer who said no to messages from one company.
 *
 * Not BelongsToCompany on purpose: the unsubscribe link is opened by a
 * customer with nobody signed in, and the read-only guard refuses every
 * no-user write into a company whose trial ended. A customer's "no" must
 * be kept whatever the company's billing state. Every read filters by
 * company_id explicitly (OptOuts).
 */
class OptOut extends Model
{
    protected $table = 'customer_messages_opt_outs';

    protected $fillable = [
        'company_id',
        'partner_id',
        'source',
        'recorded_by_id',
    ];
}
