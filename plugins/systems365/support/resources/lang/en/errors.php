<?php

return [
    'error'     => 'Error :code',
    'dashboard' => 'Go to the dashboard',
    'back'      => 'Go back',
    'sign-in'   => 'Sign in',
    'retry'     => 'Try again',
    'reference' => 'Reference for support: :id',

    '401' => [
        'title' => 'Please sign in',
        'body'  => 'You are not signed in, or your session has ended. Sign in to carry on where you left off.',
    ],
    '403' => [
        'title' => 'You don’t have access to this page',
        'body'  => 'Your role, or your company’s plan, does not include it. Ask your company administrator if you need it.',
    ],
    '404' => [
        'title' => 'We can’t find that page',
        'body'  => 'The link may be out of date, or the record was deleted or belongs to another company.',
    ],
    '419' => [
        'title' => 'This page has expired',
        'body'  => 'For your security, a page left open for a long time expires. Go back, refresh the page and try again.',
    ],
    '429' => [
        'title' => 'Too many requests',
        'body'  => 'That was a lot of requests in a short time. Wait a minute, then try again.',
    ],
    '500' => [
        'title' => 'Something went wrong on our side',
        'body'  => 'We have been told about it and are looking into it. Try again in a moment.',
    ],
    '503' => [
        'title' => 'DEKA is being updated',
        'body'  => 'We are installing an update. It usually takes a few minutes. This page will work again shortly.',
    ],
];
