<?php

return [
    'status' => [
        'draft'     => 'Rasimu',
        'scheduled' => 'Imepangwa',
        'sending'   => 'Inatumwa',
        'sent'      => 'Imetumwa',
    ],

    'audience' => [
        'one'    => 'Mteja mmoja',
        'tag'    => 'Wateja wenye lebo',
        'all'    => 'Wateja wote',
        'picked' => 'Chagua wateja',
    ],

    'recipient-status' => [
        'pending' => 'Inasubiri',
        'sent'    => 'Imetumwa',
        'failed'  => 'Imeshindikana',
        'skipped' => 'Imerukwa',
    ],

    'channel' => [
        'sms'   => 'SMS',
        'email' => 'Barua pepe',
    ],

    'reason' => [
        'opted-out'      => 'Amekataa ujumbe',
        'no-number'      => 'Hakuna namba ya simu',
        'invalid-number' => 'Namba ya simu haitumiki',
        'no-email'       => 'Hakuna barua pepe',
        'invalid-email'  => 'Barua pepe haitumiki',
        'sms-failed'     => 'Mtoa huduma wa SMS hakuukubali',
        'email-failed'   => 'Seva ya barua haikuukubali',
    ],
];
