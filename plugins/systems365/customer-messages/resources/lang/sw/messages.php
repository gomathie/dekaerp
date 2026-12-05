<?php

return [
    'model' => [
        'singular' => 'Ujumbe',
        'plural'   => 'Jumbe',
    ],

    'navigation' => 'Jumbe',
    'new'        => 'Ujumbe mpya',

    'errors' => [
        'already-sent'    => 'Ujumbe huu umeshatumwa na hauwezi kubadilishwa tena.',
        'too-far'         => 'Chagua muda ndani ya mwaka ujao.',
        'too-many-tests'  => 'Jumbe za majaribio ni nyingi mno. Jaribu tena baada ya dakika chache.',
        'test-phone'      => 'Weka namba ya simu kwa jaribio, pamoja na msimbo wa nchi kama iko nje ya nchi.',
        'no-channel'      => 'Chagua SMS, barua pepe au vyote viwili.',
        'no-body'         => 'Andika ujumbe.',
        'no-subject'      => 'Barua pepe inahitaji kichwa.',
        'no-sms-provider' => 'Kampuni hii bado haina akaunti ya SMS. Mwombe msimamizi wako aiweke katika Makampuni → Barua pepe na SMS.',
        'no-customers'    => 'Hakuna mteja anayelingana. Chagua wateja wengine au lebo nyingine.',
        'not-allowed'     => 'Huruhusiwi kutuma jumbe kwa kampuni hii.',
    ],

    'email' => [
        'sent-by'     => 'Imetumwa na :company.',
        'unsubscribe' => 'Acha kupokea jumbe hizi',
    ],

    'unsubscribe' => [
        'title'      => 'Simamisha jumbe',
        'body'       => 'Bonyeza kitufe na :company itaacha kukutumia jumbe kwa barua pepe na SMS. Taarifa muhimu kuhusu akaunti yako bado zinaweza kukufikia.',
        'button'     => 'Simamisha jumbe',
        'done-title' => 'Imekamilika',
        'done-body'  => ':company haitakutumia jumbe tena.',
    ],

    'form' => [
        'sections' => [
            'recipients' => 'Nani anapokea',
            'content'    => 'Ujumbe',
            'when'       => 'Lini',
        ],

        'title'      => 'Jina',
        'title-help' => 'Kwa ajili yako tu, mfano "Salamu za Krismasi". Wateja hawalioni.',
        'send-sms'   => 'Tuma kwa SMS',
        'send-email' => 'Tuma kwa barua pepe',

        'sms-warning' => [
            'heading' => 'Tuma SMS kwa wateja wanaozitarajia tu',
            'body'    => 'SMS zisizotakiwa ni taka. Wateja hulalamika, mtoa huduma wa SMS anaweza kuzuia jina lako la mtumaji, na sheria inawapa wateja haki ya kukataa jumbe za matangazo. Tuma kilicho na manufaa kwao, si mara kwa mara mno.',
        ],

        'no-sms-provider' => [
            'heading' => 'Kampuni hii haina akaunti ya SMS',
            'body'    => 'SMS hutumwa kupitia akaunti ya SMS ya kampuni yenyewe (kwa mfano mNotify). Mwombe msimamizi wako aiweke katika Makampuni → Barua pepe na SMS.',
        ],

        'audience'         => 'Kwa',
        'customer'         => 'Mteja',
        'customers'        => 'Wateja',
        'foreign-customer' => 'Chagua wateja wa kampuni hii tu.',
        'tag'              => 'Lebo',
        'counts'           => 'Wateja :customers · wenye simu :mobiles · wenye barua pepe :emails',
        'counts-opted-out' => '{1} :count amekataa jumbe|[2,*] :count wamekataa jumbe',

        'important'      => 'Taarifa muhimu',
        'important-help' => 'Tuma pia kwa wateja waliokataa jumbe.',

        'important-warning' => [
            'heading' => 'Kwa taarifa ambazo wateja lazima wazipokee tu',
            'body'    => 'Ujumbe huu unawafikia wateja walioomba wasitumiwe jumbe. Tumia kwa taarifa za huduma tu, kama kufungwa, mabadiliko ya anwani au tatizo la akaunti yao, kamwe si kwa matangazo. Jina lako linahifadhiwa pamoja na ujumbe.',
        ],

        'subject'   => 'Kichwa cha barua pepe',
        'body'      => 'Ujumbe',
        'body-help' => 'Weka {name} kwa jina la mteja na {company} kwa jina la kampuni yako.',
        'sms-size'  => '{1} SMS: herufi :characters, sehemu :parts|[2,*] SMS: herufi :characters, sehemu :parts',
        'send-now'  => 'Tuma sasa',
        'schedule'  => 'Panga',
        'send-at'   => 'Tuma tarehe',
    ],

    'view' => [
        'status'       => 'Hali',
        'channels'     => 'Imetumwa kwa',
        'audience'     => 'Kwa',
        'sent-at'      => 'Imetumwa',
        'send-at'      => 'Itatumwa',
        'sent'         => 'Zimetumwa',
        'failed'       => 'Zimeshindikana',
        'skipped'      => 'Zimerukwa',
        'skipped-help' => 'Wateja wasio na namba au anwani inayotumika, au waliokataa jumbe.',
        'important'    => 'Taarifa muhimu',
        'important-by' => 'Imewekwa muhimu na :name',
        'content'      => 'Ujumbe',
        'subject'      => 'Kichwa cha barua pepe',
    ],

    'table' => [
        'title'        => 'Ujumbe',
        'channels'     => 'Kwa njia ya',
        'audience'     => 'Kwa',
        'when'         => 'Lini',
        'status'       => 'Hali',
        'sent-summary' => 'zimetumwa :sent · zimeshindikana :failed',

        'actions' => [
            'view'   => 'Fungua',
            'edit'   => 'Hariri',
            'delete' => 'Futa',
        ],

        'empty' => [
            'heading'     => 'Bado hakuna jumbe',
            'description' => 'Tuma salamu, taarifa au habari kwa mteja mmoja au wengi, kwa SMS au barua pepe.',
        ],
    ],

    'recipients' => [
        'title'            => 'Wapokeaji',
        'customer'         => 'Mteja',
        'deleted-customer' => 'Mwasiliani aliyefutwa',
        'channel'          => 'Kwa njia ya',
        'address'          => 'Namba au barua pepe',
        'status'           => 'Hali',
        'sent-at'          => 'Imetumwa',
    ],

    'send' => [
        'schedule'                    => 'Panga',
        'send-now'                    => 'Tuma sasa',
        'confirm-schedule'            => 'Panga ujumbe huu?',
        'confirm-send'                => 'Tuma ujumbe huu sasa?',
        'confirm-count'               => '{0} Hakuna mteja atakayeupokea.|{1} Unakwenda kwa mteja 1.|[2,*] Unakwenda kwa wateja :count.',
        'test'                        => 'Nitumie jaribio',
        'test-tooltip'                => 'Nitumie jaribio',
        'test-description'            => 'Ujumbe unakufikia wewe tu, uone unavyosomeka.',
        'test-submit'                 => 'Tuma jaribio',
        'test-phone'                  => 'Namba yako ya simu',
        'test-sent'                   => 'Jaribio limetumwa',
        'test-failed'                 => 'Jaribio halikuweza kutumwa. Angalia mipangilio ya SMS na barua pepe ya kampuni.',
        'scheduled'                   => 'Ujumbe umepangwa',
        'sending'                     => 'Ujumbe unatumwa',
        'save-draft'                  => 'Hifadhi rasimu',
        'save-scheduled'              => 'Hifadhi',
        'refused'                     => 'Ujumbe haukutumwa',
        'cancel-schedule'             => 'Simamisha ratiba',
        'cancel-schedule-tooltip'     => 'Simamisha ratiba na uubakize kama rasimu',
        'cancel-schedule-description' => 'Ujumbe hautatumwa. Unabaki rasimu unayoweza kutuma baadaye.',
        'cancelled'                   => 'Ratiba imesimamishwa. Ujumbe ni rasimu tena.',
    ],

    'settings' => [
        'navigation'           => 'Mipangilio ya jumbe',
        'title'                => 'Jumbe kwa wateja',
        'subheading'           => 'Kwa :company',
        'status'               => 'Hali',
        'off-explanation'      => 'Jumbe zimezimwa kwa kampuni hii. Ziwashe ili kutuma SMS na barua pepe kwa wateja.',
        'on'                   => 'Zimewashwa',
        'off'                  => 'Zimezimwa',
        'sms-provider'         => 'Akaunti ya SMS',
        'sms-provider-ready'   => 'Tayari (:provider)',
        'sms-provider-missing' => 'Haijawekwa. Barua pepe inafanya kazi; SMS zinahitaji akaunti ya SMS ya kampuni yenyewe (Makampuni → Barua pepe na SMS).',
        'sms'                  => 'SMS',
        'sms-footer'           => 'Mstari unaoongezwa kwenye kila SMS',
        'sms-footer-help'      => 'Kwa mfano jinsi ya kusimamisha jumbe: "Kusimamisha, piga 024 000 0000". Wateja hawawezi kujibu STOP kwa jina la mtumaji.',
        'save'                 => 'Hifadhi',
        'saved'                => 'Imehifadhiwa',
        'enable'               => 'Washa',
        'enable-description'   => 'Wafanyakazi wenye ruhusa wataweza kutuma SMS na barua pepe kwa wateja wa kampuni hii.',
        'enabled'              => 'Jumbe kwa wateja zimewashwa',
        'disable'              => 'Zima',
        'disable-description'  => 'Jumbe zilizopangwa zinasimama hadi jumbe ziwashwe tena.',
        'disabled'             => 'Jumbe kwa wateja zimezimwa',
    ],

    'contact' => [
        'send'              => 'Tuma ujumbe',
        'stop'              => 'Simamisha jumbe',
        'stop-tooltip'      => 'Simamisha jumbe kwa mteja huyu',
        'stop-description'  => 'Mteja huyu hatapokea jumbe zaidi kutoka kampuni yako, isipokuwa taarifa muhimu.',
        'stopped'           => 'Jumbe zimesimamishwa kwa mteja huyu',
        'allow'             => 'Ruhusu jumbe',
        'allow-tooltip'     => 'Mteja huyu amekataa jumbe. Ziruhusu tena',
        'allow-description' => 'Fanya hivi tu kama mteja ameomba kupokea jumbe tena.',
        'allowed'           => 'Jumbe zimeruhusiwa tena',
        'tab'               => 'Jumbe',
        'opted-out'         => 'Amekataa jumbe',
        'receives'          => 'Anapokea jumbe',
        'history'           => 'Jumbe za mwisho',
        'empty'             => 'Bado hakuna ujumbe uliotumwa.',
    ],
];
