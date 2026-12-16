<?php

return [
    'errors' => [
        'not-configured'   => 'No GPS platform is set up for this company.',
        'address-refused'  => 'This address is not allowed. Use the platform’s own HTTPS address.',
        'sign-in-failed'   => 'The GPS platform refused the sign-in. Check the account details.',
        'http-error'       => 'The GPS platform answered with an error (HTTP :status).',
        'invalid-response' => 'The GPS platform sent an answer DEKA could not read.',
        'platform-error'   => 'The GPS platform reported an error (code :code).',
        'too-frequent'     => 'The GPS platform asked us to slow down. DEKA will try again later.',
        'unreachable'      => 'The GPS platform could not be reached.',
    ],
];
