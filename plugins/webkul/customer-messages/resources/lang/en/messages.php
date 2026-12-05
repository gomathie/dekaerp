<?php

return [
    'model' => [
        'singular' => 'Message',
        'plural'   => 'Messages',
    ],

    'navigation' => 'Messages',
    'new'        => 'New message',

    'errors' => [
        'already-sent'    => 'This message has already gone out and can no longer be changed.',
        'too-far'         => 'Choose a time within the next year.',
        'too-many-tests'  => 'Too many test messages. Try again in a few minutes.',
        'test-phone'      => 'Enter a mobile number for the test, with its country code if it is abroad.',
        'no-channel'      => 'Choose SMS, email or both.',
        'no-body'         => 'Write the message.',
        'no-subject'      => 'An email needs a subject.',
        'no-sms-provider' => 'This company has no SMS account yet. Ask your administrator to set it up under Companies → Email and SMS.',
        'no-customers'    => 'No customer matches. Choose other customers or another tag.',
        'not-allowed'     => 'You may not send messages for this company.',
    ],

    'email' => [
        'sent-by'     => 'Sent by :company.',
        'unsubscribe' => 'Stop receiving these messages',
    ],

    'unsubscribe' => [
        'title'      => 'Stop messages',
        'body'       => 'Click the button and :company will stop sending you messages by email and SMS. Important notices about your account may still reach you.',
        'button'     => 'Stop messages',
        'done-title' => 'Done',
        'done-body'  => ':company will no longer send you messages.',
    ],

    'form' => [
        'sections' => [
            'recipients' => 'Who receives it',
            'content'    => 'Message',
            'when'       => 'When',
        ],

        'title'      => 'Name',
        'title-help' => 'For you only, e.g. "Christmas greeting". Customers do not see it.',
        'send-sms'   => 'Send by SMS',
        'send-email' => 'Send by email',

        'sms-warning' => [
            'heading' => 'Send SMS only to customers who expect it',
            'body'    => 'Unwanted SMS is spam. Customers complain, the SMS provider can block your sender name, and the law gives customers the right to refuse marketing messages. Send what is useful to them, not too often.',
        ],

        'no-sms-provider' => [
            'heading' => 'No SMS account for this company',
            'body'    => 'SMS goes out through the company\'s own SMS account (for example mNotify). Ask your administrator to set it up under Companies → Email and SMS.',
        ],

        'audience'         => 'To',
        'customer'         => 'Customer',
        'customers'        => 'Customers',
        'foreign-customer' => 'Choose customers of this company only.',
        'tag'              => 'Tag',
        'counts'           => ':customers customers · :mobiles with a mobile · :emails with an email',
        'counts-opted-out' => '{1} :count said no to messages|[2,*] :count said no to messages',

        'important'      => 'Important notice',
        'important-help' => 'Also send to customers who said no to messages.',

        'important-warning' => [
            'heading' => 'Only for notices customers must receive',
            'body'    => 'This reaches customers who asked not to receive messages. Use it only for service notices such as a closure, a change of address or an issue with their account, never for promotions. Your name is kept with the message.',
        ],

        'subject'   => 'Email subject',
        'body'      => 'Message',
        'body-help' => 'Insert {name} for the customer\'s name and {company} for your company\'s name.',
        'sms-size'  => '{1} SMS: :characters characters, :parts part|[2,*] SMS: :characters characters, :parts parts',
        'send-now'  => 'Send now',
        'schedule'  => 'Schedule',
        'send-at'   => 'Send on',
    ],

    'view' => [
        'status'       => 'Status',
        'channels'     => 'Sent by',
        'audience'     => 'To',
        'sent-at'      => 'Sent',
        'send-at'      => 'Goes out',
        'sent'         => 'Sent',
        'failed'       => 'Failed',
        'skipped'      => 'Skipped',
        'skipped-help' => 'Customers with no usable number or address, or who said no to messages.',
        'important'    => 'Important notice',
        'important-by' => 'Marked important by :name',
        'content'      => 'Message',
        'subject'      => 'Email subject',
    ],

    'table' => [
        'title'        => 'Message',
        'channels'     => 'By',
        'audience'     => 'To',
        'when'         => 'When',
        'status'       => 'Status',
        'sent-summary' => ':sent sent · :failed failed',

        'actions' => [
            'view'   => 'Open',
            'edit'   => 'Edit',
            'delete' => 'Delete',
        ],

        'empty' => [
            'heading'     => 'No messages yet',
            'description' => 'Send a greeting, a notice or news to one customer or many, by SMS or email.',
        ],
    ],

    'recipients' => [
        'title'            => 'Recipients',
        'customer'         => 'Customer',
        'deleted-customer' => 'Deleted contact',
        'channel'          => 'By',
        'address'          => 'Number or email',
        'status'           => 'Status',
        'sent-at'          => 'Sent',
    ],

    'send' => [
        'schedule'                    => 'Schedule',
        'send-now'                    => 'Send now',
        'confirm-schedule'            => 'Schedule this message?',
        'confirm-send'                => 'Send this message now?',
        'confirm-count'               => '{0} No customer will receive it.|{1} It goes to 1 customer.|[2,*] It goes to :count customers.',
        'test'                        => 'Send me a test',
        'test-tooltip'                => 'Send me a test',
        'test-description'            => 'The message goes to you only, to see how it reads.',
        'test-submit'                 => 'Send test',
        'test-phone'                  => 'Your mobile number',
        'test-sent'                   => 'Test sent',
        'test-failed'                 => 'The test could not be sent. Check the company\'s SMS and email settings.',
        'scheduled'                   => 'Message scheduled',
        'sending'                     => 'Message is going out',
        'save-draft'                  => 'Save draft',
        'save-scheduled'              => 'Save',
        'refused'                     => 'The message was not sent',
        'cancel-schedule'             => 'Stop schedule',
        'cancel-schedule-tooltip'     => 'Stop the schedule and keep it as a draft',
        'cancel-schedule-description' => 'The message will not go out. It stays as a draft you can send later.',
        'cancelled'                   => 'Schedule stopped. The message is a draft again.',
    ],

    'settings' => [
        'navigation'           => 'Message settings',
        'title'                => 'Customer messages',
        'subheading'           => 'For :company',
        'status'               => 'Status',
        'off-explanation'      => 'Messages are off for this company. Switch them on to send SMS and email to customers.',
        'on'                   => 'On',
        'off'                  => 'Off',
        'sms-provider'         => 'SMS account',
        'sms-provider-ready'   => 'Ready (:provider)',
        'sms-provider-missing' => 'Not set up. Email works; SMS needs the company\'s own SMS account (Companies → Email and SMS).',
        'sms'                  => 'SMS',
        'sms-footer'           => 'Line added to every SMS',
        'sms-footer-help'      => 'For example how to stop messages: "To stop, call 024 000 0000". Customers cannot reply STOP to a sender name.',
        'save'                 => 'Save',
        'saved'                => 'Saved',
        'enable'               => 'Switch on',
        'enable-description'   => 'Staff with permission can then send SMS and email to this company\'s customers.',
        'enabled'              => 'Customer messages are on',
        'disable'              => 'Switch off',
        'disable-description'  => 'Scheduled messages stop until messages are switched on again.',
        'disabled'             => 'Customer messages are off',
    ],

    'contact' => [
        'send'              => 'Send message',
        'stop'              => 'Stop messages',
        'stop-tooltip'      => 'Stop messages to this customer',
        'stop-description'  => 'This customer will receive no more messages from your company, except important notices.',
        'stopped'           => 'Messages stopped for this customer',
        'allow'             => 'Allow messages',
        'allow-tooltip'     => 'This customer said no to messages. Allow them again',
        'allow-description' => 'Only do this if the customer asked to receive messages again.',
        'allowed'           => 'Messages allowed again',
        'tab'               => 'Messages',
        'opted-out'         => 'Said no to messages',
        'receives'          => 'Receives messages',
        'history'           => 'Last messages',
        'empty'             => 'No message sent yet.',
    ],
];
