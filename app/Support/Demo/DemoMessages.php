<?php

namespace App\Support\Demo;

use Systems365\CustomerMessage\Enums\Audience;
use Systems365\CustomerMessage\Models\Message;

/**
 * A promotion to every customer (plan 06, any profile). Reads the profile's
 * extras key `promotion`: ['title', 'body'] ({name} and {company} are
 * filled per customer).
 *
 * Left a draft on purpose, not marked sent: sending goes only through
 * MessageSender and the company's own SMS provider (protected decision,
 * customer messages), and the demo's phone numbers are invented, so a real
 * send would text strangers. Marking it sent by a query would bypass the
 * sender, which alone moves a message's status. A visitor opens the draft,
 * sees the audience and the text, and can send a test.
 */
class DemoMessages
{
    public function run(DemoPopulator $demo): string
    {
        $promotion = $demo->profile()->extras()['promotion'] ?? null;

        if (! $promotion || ! class_exists(Message::class)) {
            return 'skipped: this demo has no promotion.';
        }

        $companyId = $demo->company()->id;

        if (Message::withoutGlobalScopes()->where('company_id', $companyId)->where('title', $promotion['title'])->exists()) {
            return 'skipped: the promotion is already there.';
        }

        Message::query()->create([
            'company_id' => $companyId,
            'title'      => $promotion['title'],
            'send_sms'   => true,
            'send_email' => false,
            'audience'   => Audience::All,
            'body'       => $promotion['body'],
        ]);

        return 'promotion SMS written as a draft (not sent: invented numbers).';
    }
}
