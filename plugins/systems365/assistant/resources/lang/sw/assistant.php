<?php

return [
    'navigation' => [
        'group' => 'Deka AI',
    ],

    'panel' => [
        'button'             => 'Deka AI',
        'greeting'           => 'Habari, mimi ni Deka AI, msaidizi wako wa DEKA.',
        'heading'            => 'Deka AI',
        'description'        => 'Maswali kuhusu kutumia DEKA, yanayojibiwa kutoka kwenye mwongozo.',
        'try'                => 'Jaribu mojawapo ya haya, au andika swali lako:',
        'placeholder'        => 'Uliza swali kuhusu DEKA',
        'send'               => 'Tuma',
        'thinking'           => 'Inatafuta kwenye mwongozo…',
        'sources'            => 'Kutoka',
        'helpful'            => 'Imesaidia',
        'not-helpful'        => 'Haijasaidia',
        'thanks'             => 'Asante kwa maoni yako.',
        'failed'             => 'Deka AI haikuweza kujibu sasa hivi. Jaribu tena baada ya muda mfupi, au fungua Msaada.',
        'failed-with-guide'  => 'Deka AI haikuweza kufikia huduma yake ya AI sasa hivi. Makala hizi za mwongozo zinalingana na swali lako.',
        'failed-with-answer' => 'Deka AI haikuweza kufikia huduma yake ya AI sasa hivi. Hiki ndicho mwongozo unasema:',
        'matching'           => 'Makala za mwongozo zinazolingana',
        'procedures'         => 'Taratibu za kampuni yako',
        'new'                => 'Swali jipya',
        'clear'              => 'Futa historia',
        'clear-confirm'      => 'Ufute mazungumzo yako yote ya Deka AI katika kampuni hii?',
        'history-cleared'    => 'Historia yako ya Deka AI katika kampuni hii imefutwa.',
        'history'            => 'Maswali ya awali',
        'open-help'          => 'Fungua Msaada',
        'disclaimer'         => 'Majibu yanatoka kwenye mwongozo wa DEKA na yanaweza kuwa na makosa. Angalia makala iliyoonyeshwa kabla ya kuchukua hatua.',
        'learning-notice'    => 'Ukiweka alama ya Linasaidia kwenye jibu, wafanyakazi wa DEKA wanaweza kusoma swali na jibu hilo ili kuandika jibu bora kwa kila mtu. Usiweke majina ya watu, wateja wala kiasi cha pesa.',
    ],

    'guide-only' => [
        'answered'   => 'Majibu ya AI hayapatikani sasa hivi. Hiki ndicho mwongozo unasema:',
        'found'      => 'Majibu ya AI bado hayapatikani, kwa hivyo hizi ni makala za mwongozo zinazolingana zaidi na swali lako.',
        'none'       => 'Majibu ya AI bado hayapatikani, na hakuna makala ya mwongozo inayolingana na maneno haya. Jaribu maneno mengine, au fungua Msaada.',
        'procedures' => 'Majibu ya AI hayapatikani kwa sasa. Taratibu hizi za kampuni yako zinalingana na swali lako.',
    ],

    'suggestions' => [
        '0' => 'Ninawezaje kurekodi malipo ya sehemu kwenye ankara?',
        '1' => 'Ninawezaje kuongeza mtumiaji kwenye kampuni yangu?',
        '2' => 'Nini kipya katika DEKA?',
    ],

    'sources' => [
        'whats-new'       => 'Nini kipya',
        'invoices'        => 'Ankara za wateja',
        'late-deliveries' => 'Uwasilishaji uliochelewa',
        'late-receipts'   => 'Mapokezi yaliyochelewa',
        'to-receive'      => 'Maagizo ya ununuzi yanayosubiri bidhaa',
    ],

    'tables' => [
        'overdue'   => 'Ankara za zamani zaidi zilizochelewa',
        'number'    => 'Namba',
        'customer'  => 'Mteja',
        'due'       => 'Tarehe ya mwisho',
        'days-late' => 'Siku za kuchelewa',
        'owed'      => 'Kinachodaiwa',
        'reference' => 'Kumbukumbu',
        'contact'   => 'Mwasiliani',
        'scheduled' => 'Iliyopangwa',
        'supplier'  => 'Msambazaji',
        'ordered'   => 'Iliagizwa',
    ],

    'charts' => [
        'sales'           => 'Mauzo',
        'purchases'       => 'Manunuzi',
        'money-in'        => 'Pesa zilizoingia',
        'money-out'       => 'Pesa zilizotoka',
        'deliveries-done' => 'Uwasilishaji uliokamilika',
        'receipts-done'   => 'Mapokezi yaliyokamilika',
        'total'           => 'Jumla: :amount',
    ],

    'rankings' => [
        'customers'   => 'Wateja bora',
        'products'    => 'Bidhaa bora',
        'suppliers'   => 'Wasambazaji wakuu',
        'product'     => 'Bidhaa',
        'sales'       => 'Mauzo',
        'quantity'    => 'Kiasi',
        'orders'      => 'Oda',
        'sales-value' => 'Thamani ya mauzo',
        'spent'       => 'Kilichotumika',
        'no-name'     => 'Hakuna jina',
    ],

    'blocks' => [
        'open'      => 'Fungua',
        'open-list' => 'Fungua orodha',
        'more'      => '{1} :count zaidi haijaonyeshwa|[2,*] :count zaidi hazijaonyeshwa',
    ],

    'figures' => [
        'overdue' => 'Ankara zilizochelewa',
        'owed'    => 'Kiasi kinachodaiwa',
        'drafts'  => 'Ankara za rasimu',
        'open'    => 'Fungua',
    ],

    'refusals' => [
        'not-allowed'  => 'Deka AI haipatikani kwako katika kampuni hii.',
        'paused'       => 'Deka AI imesimamishwa kwa muda. Msaada bado unafanya kazi.',
        'empty'        => 'Andika swali kwanza.',
        'too-long'     => 'Swali ni refu mno. Liweke chini ya herufi 1,000.',
        'rate-limited' => 'Umeuliza maswali mengi katika saa iliyopita. Jaribu tena baadaye kidogo.',
        'budget'       => 'Kampuni hii imetumia kiasi chake cha Deka AI kwa mwezi huu. Kinaanza tena mwezi ujao. Msaada bado unafanya kazi.',
        'not-found'    => 'Mazungumzo hayo hayapatikani tena. Anza swali jipya.',
        'read-only'    => 'Kampuni hii iko katika hali ya kusoma tu kwa sasa, kwa hiyo Deka AI haiwezi kuhifadhi swali lako.',
    ],

    'conversations' => [
        'title' => 'Maswali yako ya Deka AI',
        'kept'  => 'Mazungumzo huhifadhiwa kwa siku :days baada ya ujumbe wa mwisho.',
        'empty' => 'Bado hujauliza chochote. Tumia kitufe cha Deka AI kwenye upau wa juu.',
    ],

    'settings' => [
        'title'            => 'Deka AI',
        'saved'            => 'Imehifadhiwa.',
        'on'               => 'Imewashwa',
        'off'              => 'Imezimwa',
        'provider'         => 'Huduma ya AI',
        'provider-ready'   => 'Tayari',
        'provider-missing' => 'Hakuna huduma ya AI iliyowekwa bado, kwa hivyo Deka AI inajibu kwa makala za mwongozo zinazolingana tu. Wasiliana na msaada wa DEKA ili kuongeza moja.',
        'usage'            => 'Matumizi mwezi huu',
        'usage-value'      => ':used kati ya tokeni :budget',
        'status-help'      => 'Ikiwashwa, kila mtu katika kampuni hii ambaye jukumu lake linaruhusu ataona kitufe cha Deka AI kwenye upau wa juu. Maswali na maandishi ya mwongozo hutumwa kwa huduma ya AI ili kuandika jibu.',
        'data-help'        => 'Deka AI inaweza pia kujibu kuhusu takwimu za kampuni hii, kama ankara zilizopitwa na muda, uwasilishaji uliochelewa na maagizo ya ununuzi yanayosubiri bidhaa. Takwimu hizo hutumwa kwa huduma ya AI. Kila mtu anaona tu takwimu ambazo jukumu lake linaruhusu.',
        'data-off'         => 'Hairuhusiwi. Deka AI inajibu kutoka kwenye mwongozo pekee.',
        'data-on'          => 'Imeruhusiwa na :name tarehe :date.',
        'procedures-help'  => 'Kwa ridhaa yenu, Deka AI inaweza kujibu kutoka kwenye taratibu zilizochapishwa za kampuni yenu. Bila ridhaa hiyo, watu bado wanaona viungo vya taratibu zinazolingana na swali lao.',
        'procedures-off'   => 'Hairuhusiwi. Deka AI inaonyesha viungo vya taratibu zinazolingana na haizisomi.',

        'sections' => [
            'status'     => 'Hali',
            'data'       => 'Maswali kuhusu takwimu zenu',
            'procedures' => 'Taratibu zenu',
        ],

        'actions' => [
            'enable'                 => 'Washa',
            'enable-description'     => 'Maswali yanayoandikwa kwenye Deka AI, na makala za mwongozo zinazotumika kuyajibu, yatatumwa kwa huduma ya AI.',
            'disable'                => 'Zima',
            'allow-data'             => 'Ruhusu maswali kuhusu takwimu zetu',
            'allow-data-description' => 'Takwimu za kampuni hii (idadi na jumla, kamwe si majina wala maelezo) zitatumwa kwa huduma ya AI mtu anapoziuliza. Ridhaa yako inarekodiwa pamoja na jina lako na tarehe. Unaweza kuisimamisha wakati wowote.',
            'stop-data'              => 'Simamisha maswali kuhusu takwimu zetu',
            'allow-procedures'       => 'Ruhusu Deka AI isome taratibu zetu',
            'agree-procedures'       => 'Deka AI inaweza kusoma taratibu zenu zilizochapishwa ili kujibu maswali. Maandishi yake hutumwa kwa mtoa huduma wa AI.',
            'stop-procedures'        => 'Zuia Deka AI kusoma taratibu zetu',
        ],
    ],

    'usage' => [
        'title'     => 'Matumizi ya Deka AI',
        'running'   => 'Deka AI inafanya kazi.',
        'paused'    => 'Deka AI imesimamishwa kwa kampuni zote.',
        'providers' => 'Huduma za AI zenye ufunguo, kwa mpangilio zinavyojaribiwa: :providers',
        'empty'     => 'Hakuna kampuni iliyowasha Deka AI bado.',

        'columns' => [
            'company'   => 'Kampuni',
            'enabled'   => 'Imewashwa',
            'figures'   => 'Takwimu zimeruhusiwa',
            'questions' => 'Maswali mwezi huu',
            'tokens'    => 'Tokeni mwezi huu',
            'budget'    => 'Bajeti ya mwezi',
        ],

        'actions' => [
            'budget'            => 'Bajeti',
            'budget-field'      => 'Bajeti ya mwezi kwa tokeni',
            'budget-help'       => 'Acha wazi kwa kiasi cha kawaida cha tokeni :default.',
            'pause'             => 'Simamisha kwa wote',
            'pause-description' => 'Hakuna kampuni itakayoweza kuuliza maswali hadi Deka AI irejeshwe. Tumia wakati wa hitilafu ya huduma ya AI.',
            'resume'            => 'Rejesha',
        ],
    ],
    'saved' => [
        'title'             => 'Majibu yaliyohifadhiwa',
        'intro'             => 'Majibu yaliyoandikwa ambayo Deka AI hutoa wakati hakuna huduma ya AI inayoweza kujibu: hakuna ufunguo, bajeti ya mwezi ya kampuni imekwisha, au huduma haipatikani. Kila jibu hulinganishwa na maswali kwa maneno yake. Maandishi ya kawaida tu: **herufi nzito**, na mistari inayoanza na - au 1. huwa orodha. Viungo havionyeshwi.',
        'saved'             => 'Jibu limehifadhiwa.',
        'empty'             => 'Bado hakuna majibu yaliyohifadhiwa',
        'empty-description' => 'Bila hayo, Deka AI hujibu kutoka kwa mwongozo tu.',
        'fields'            => [
            'question'      => 'Swali',
            'origin'        => 'Chanzo',
            'phrases'       => 'Njia nyingine za kuuliza',
            'phrases-help'  => 'Moja kwa kila mstari. Kila moja hulinganishwa peke yake.',
            'answer'        => 'Jibu',
            'answer-help'   => 'Maandishi ya kawaida. Tumia **herufi nzito**, na anza mistari kwa - au 1. kwa orodha. Viungo huondolewa yanapoonyeshwa.',
            'locale'        => 'Lugha',
            'audience'      => 'Nani anaweza kulipokea',
            'audience-help' => 'Hadhira zilezile za mwongozo. Jibu la wasimamizi halionyeshwi kamwe kwa watumiaji wengine.',
            'active'        => 'Linatumika',
            'used'          => 'Mara lilivyotumika',
        ],
        'actions' => [
            'create'              => 'Jibu jipya',
            'edit'                => 'Hariri',
            'delete'              => 'Futa',
            'turn-on'             => 'Washa',
            'turn-on-many'        => 'Washa majibu uliyochagua? Yasome kwanza: yatatolewa kwa hadhira yao yote.',
            'prepare'             => 'Andaa majibu kwa AI',
            'prepare-description' => 'Huiuliza AI kuhusu kila makala ya mwongozo kwa lugha hii na kuacha kila jibu limezimwa hadi ulisome. Hutumia salio la AI mara moja tu; majibu huendelea kufanya kazi salio likiisha. Hakuna data ya kampuni inayotumwa.',
            'prepare-queued'      => 'Makala :count zimewekwa kwenye foleni. Majibu yataonekana hapa yakiwa tayari.',
        ],
        'origins' => [
            'written'  => 'Limeandikwa',
            'prepared' => 'Limeandaliwa na AI',
            'learned'  => 'Kutoka jibu lililosaidia',
        ],
        'review' => [
            'learned'  => 'Hili limetoka kwenye swali la mtu mmoja. Kabla ya kuliwasha, ondoa chochote kumhusu yeye au kampuni yake: majina, wateja, kiasi.',
            'prepared' => 'Limeandikwa na AI kutoka kwenye mwongozo. Hakikisha hatua zinalingana na skrini kabla ya kuliwasha.',
        ],
    ],
];
