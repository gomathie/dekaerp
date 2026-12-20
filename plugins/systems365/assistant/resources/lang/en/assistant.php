<?php

return [
    'navigation' => [
        'group' => 'Deka AI',
    ],

    'panel' => [
        'button'             => 'Deka AI',
        'greeting'           => 'Hi, I\'m Deka AI, your DEKA assistant.',
        'heading'            => 'Deka AI',
        'description'        => 'Questions about using DEKA, answered from the guide.',
        'try'                => 'Try one of these, or type your own question:',
        'placeholder'        => 'Ask a question about DEKA',
        'send'               => 'Send',
        'thinking'           => 'Looking in the guide…',
        'sources'            => 'Based on',
        'helpful'            => 'Helpful',
        'not-helpful'        => 'Not helpful',
        'thanks'             => 'Thank you for the feedback.',
        'failed'             => 'Deka AI could not answer just now. Try again in a moment, or open Help.',
        'failed-with-guide'  => 'Deka AI could not reach its AI service just now. These guide articles match your question.',
        'failed-with-answer' => 'Deka AI could not reach its AI service just now. This is what the guide says:',
        'matching'           => 'Guide articles that match',
        'procedures'         => 'Your company\'s procedures',
        'new'                => 'New question',
        'clear'              => 'Clear history',
        'clear-confirm'      => 'Delete all your Deka AI conversations in this company?',
        'history-cleared'    => 'Your Deka AI history in this company is cleared.',
        'history'            => 'Past questions',
        'open-help'          => 'Open Help',
        'disclaimer'         => 'Answers come from the DEKA guide and can be wrong. Check the linked article before acting.',
        'learning-notice'    => 'If you mark an answer Helpful, DEKA staff may read that question and answer to write a better answer for everyone. Leave out names of people, customers and amounts.',
    ],

    'guide-only' => [
        'answered'   => 'AI answers are not available just now. This is what the guide says:',
        'found'      => 'AI answers are not available yet, so here are the guide articles that best match your question.',
        'none'       => 'AI answers are not available yet, and no guide article matches these words. Try other words, or open Help.',
        'procedures' => 'AI answers are not available just now. These procedures of your company match your question.',
    ],

    'suggestions' => [
        '0' => 'How do I record a part payment on an invoice?',
        '1' => 'How do I add a new user to my company?',
        '2' => 'What changed in DEKA recently?',
    ],

    'sources' => [
        'whats-new'       => 'What\'s new',
        'invoices'        => 'Customer invoices',
        'late-deliveries' => 'Late deliveries',
        'late-receipts'   => 'Late receipts',
        'to-receive'      => 'Purchase orders to receive',
    ],

    'tables' => [
        'overdue'   => 'Oldest overdue invoices',
        'number'    => 'Number',
        'customer'  => 'Customer',
        'due'       => 'Due',
        'days-late' => 'Days late',
        'owed'      => 'Still owed',
        'reference' => 'Reference',
        'contact'   => 'Contact',
        'scheduled' => 'Scheduled',
        'supplier'  => 'Supplier',
        'ordered'   => 'Ordered',
    ],

    'charts' => [
        'sales'           => 'Sales',
        'purchases'       => 'Purchases',
        'money-in'        => 'Money in',
        'money-out'       => 'Money out',
        'deliveries-done' => 'Deliveries done',
        'receipts-done'   => 'Receipts done',
        'total'           => 'Total: :amount',
    ],

    'rankings' => [
        'customers'   => 'Top customers',
        'products'    => 'Top products',
        'suppliers'   => 'Top suppliers',
        'product'     => 'Product',
        'sales'       => 'Sales',
        'quantity'    => 'Quantity',
        'orders'      => 'Orders',
        'sales-value' => 'Sales value',
        'spent'       => 'Spent',
        'no-name'     => 'No name',
    ],

    'blocks' => [
        'open'      => 'Open',
        'open-list' => 'Open the list',
        'more'      => '{1} :count more not shown|[2,*] :count more not shown',
    ],

    'figures' => [
        'overdue' => 'Overdue invoices',
        'owed'    => 'Still owed',
        'drafts'  => 'Draft invoices',
        'open'    => 'Open',
    ],

    'refusals' => [
        'not-allowed'  => 'Deka AI is not available to you in this company.',
        'paused'       => 'Deka AI is paused for the moment. Help still works.',
        'empty'        => 'Type a question first.',
        'too-long'     => 'That question is too long. Keep it under 1,000 characters.',
        'rate-limited' => 'You have asked many questions in the last hour. Try again a little later.',
        'budget'       => 'This company has used its Deka AI allowance for this month. It starts again next month. Help still works.',
        'not-found'    => 'That conversation is no longer available. Start a new question.',
        'read-only'    => 'This company is read-only at the moment, so Deka AI cannot save your question.',
    ],

    'conversations' => [
        'title' => 'Your Deka AI questions',
        'kept'  => 'Conversations are kept for :days days after the last message.',
        'empty' => 'You have not asked anything yet. Use the Deka AI button in the top bar.',
    ],

    'settings' => [
        'title'            => 'Deka AI',
        'saved'            => 'Saved.',
        'on'               => 'On',
        'off'              => 'Off',
        'provider'         => 'AI service',
        'provider-ready'   => 'Ready',
        'provider-missing' => 'No AI service is set up yet, so Deka AI answers with matching guide articles only. Contact DEKA support to add one.',
        'usage'            => 'Use this month',
        'usage-value'      => ':used of :budget tokens',
        'status-help'      => 'When on, everyone in this company whose role allows it sees the Deka AI button in the top bar. Questions and the guide text are sent to the AI service to write the answer.',
        'data-help'        => 'Deka AI can also answer questions about this company\'s own figures, such as overdue invoices, late deliveries and purchase orders waiting for goods. Those figures are then sent to the AI service. Each person still sees only the figures their role allows.',
        'data-off'         => 'Not allowed. Deka AI answers from the guide only.',
        'data-on'          => 'Allowed by :name on :date.',
        'procedures-help'  => 'With your agreement, Deka AI can answer from your company\'s published procedures. Without it, people still see links to the procedures that match their question.',
        'procedures-off'   => 'Not allowed. Deka AI shows links to matching procedures and does not read them.',

        'sections' => [
            'status'     => 'Status',
            'data'       => 'Questions about your own figures',
            'procedures' => 'Your procedures',
        ],

        'actions' => [
            'enable'                 => 'Switch on',
            'enable-description'     => 'Questions typed into Deka AI, and the guide articles used to answer them, will be sent to the AI service.',
            'disable'                => 'Switch off',
            'allow-data'             => 'Allow questions about our figures',
            'allow-data-description' => 'This company\'s figures (counts and totals, never names or notes) will be sent to the AI service when someone asks about them. Your agreement is recorded with your name and the date. You can stop it at any time.',
            'stop-data'              => 'Stop questions about our figures',
            'allow-procedures'       => 'Let Deka AI read our procedures',
            'agree-procedures'       => 'Deka AI may read your published procedures to answer questions. Their text is sent to the AI provider.',
            'stop-procedures'        => 'Stop Deka AI reading our procedures',
        ],
    ],

    'usage' => [
        'title'     => 'Deka AI use',
        'running'   => 'Deka AI is running.',
        'paused'    => 'Deka AI is paused for every company.',
        'providers' => 'AI services with a key, in the order they are tried: :providers',
        'empty'     => 'No company has switched Deka AI on yet.',

        'columns' => [
            'company'   => 'Company',
            'enabled'   => 'On',
            'figures'   => 'Figures allowed',
            'questions' => 'Questions this month',
            'tokens'    => 'Tokens this month',
            'budget'    => 'Monthly budget',
        ],

        'actions' => [
            'budget'            => 'Budget',
            'budget-field'      => 'Monthly budget in tokens',
            'budget-help'       => 'Leave empty for the default of :default tokens.',
            'pause'             => 'Pause for everyone',
            'pause-description' => 'No company can ask questions until Deka AI is resumed. Use this during an AI service incident.',
            'resume'            => 'Resume',
        ],
    ],
    'saved' => [
        'title'             => 'Saved answers',
        'intro'             => 'Written answers Deka AI gives when no AI service can answer: no key set, a company\'s monthly budget used up, or the service down. Each answer is matched to questions by its words. Plain text only: **bold**, and lines starting with - or 1. become lists. Links are not shown.',
        'saved'             => 'Answer saved.',
        'empty'             => 'No saved answers yet',
        'empty-description' => 'Without them, Deka AI answers from the guide only.',
        'fields'            => [
            'question'      => 'Question',
            'origin'        => 'Source',
            'phrases'       => 'Other ways to ask',
            'phrases-help'  => 'One per line. Each is matched on its own.',
            'answer'        => 'Answer',
            'answer-help'   => 'Plain text. Use **bold**, and start lines with - or 1. for lists. Links are removed when shown.',
            'locale'        => 'Language',
            'audience'      => 'Who may receive it',
            'audience-help' => 'The same audiences as the guide. An administrator answer is never shown to other users.',
            'active'        => 'In use',
            'used'          => 'Times used',
        ],
        'actions' => [
            'create'              => 'New answer',
            'edit'                => 'Edit',
            'delete'              => 'Delete',
            'turn-on'             => 'Turn on',
            'turn-on-many'        => 'Turn on the selected answers? Read them first: they will be given to everyone in their audience.',
            'prepare'             => 'Prepare answers with AI',
            'prepare-description' => 'Asks the AI about each guide article in this language and keeps every answer switched off until you have read it. Uses AI credit once; the answers keep working when the credit is gone. No company data is sent.',
            'prepare-queued'      => ':count articles queued. Their answers appear here as they are ready.',
        ],
        'origins' => [
            'written'  => 'Written',
            'prepared' => 'Prepared with AI',
            'learned'  => 'From a Helpful answer',
        ],
        'review' => [
            'learned'  => 'This came from a person\'s own question. Before turning it on, remove anything about them or their company: names, customers, amounts.',
            'prepared' => 'Written by the AI from the guide. Check the steps match the screens before turning it on.',
        ],
    ],
];
