<?php

return [
    'navigation' => [
        'group' => 'Ask DEKA',
    ],

    'panel' => [
        'button'            => 'Ask DEKA',
        'heading'           => 'Ask DEKA',
        'description'       => 'Maswali kuhusu kutumia DEKA, yanayojibiwa kutoka kwenye mwongozo.',
        'try'               => 'Jaribu mojawapo ya haya, au andika swali lako:',
        'placeholder'       => 'Uliza swali kuhusu DEKA',
        'send'              => 'Tuma',
        'thinking'          => 'Inatafuta kwenye mwongozo…',
        'sources'           => 'Kutoka',
        'helpful'           => 'Imesaidia',
        'not-helpful'       => 'Haijasaidia',
        'thanks'            => 'Asante kwa maoni yako.',
        'failed'            => 'Ask DEKA haikuweza kujibu sasa hivi. Jaribu tena baada ya muda mfupi, au fungua Msaada.',
        'failed-with-guide' => 'Ask DEKA haikuweza kufikia huduma yake ya AI sasa hivi. Makala hizi za mwongozo zinalingana na swali lako.',
        'matching'          => 'Makala za mwongozo zinazolingana',
        'new'               => 'Swali jipya',
        'clear'             => 'Futa historia',
        'clear-confirm'     => 'Ufute mazungumzo yako yote ya Ask DEKA katika kampuni hii?',
        'history-cleared'   => 'Historia yako ya Ask DEKA katika kampuni hii imefutwa.',
        'history'           => 'Maswali ya awali',
        'open-help'         => 'Fungua Msaada',
        'disclaimer'        => 'Majibu yanatoka kwenye mwongozo wa DEKA na yanaweza kuwa na makosa. Angalia makala iliyoonyeshwa kabla ya kuchukua hatua.',
    ],

    'guide-only' => [
        'found' => 'Majibu ya AI bado hayapatikani, kwa hivyo hizi ni makala za mwongozo zinazolingana zaidi na swali lako.',
        'none'  => 'Majibu ya AI bado hayapatikani, na hakuna makala ya mwongozo inayolingana na maneno haya. Jaribu maneno mengine, au fungua Msaada.',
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

    'refusals' => [
        'not-allowed'  => 'Ask DEKA haipatikani kwako katika kampuni hii.',
        'paused'       => 'Ask DEKA imesimamishwa kwa muda. Msaada bado unafanya kazi.',
        'empty'        => 'Andika swali kwanza.',
        'too-long'     => 'Swali ni refu mno. Liweke chini ya herufi 1,000.',
        'rate-limited' => 'Umeuliza maswali mengi katika saa iliyopita. Jaribu tena baadaye kidogo.',
        'budget'       => 'Kampuni hii imetumia kiasi chake cha Ask DEKA kwa mwezi huu. Kinaanza tena mwezi ujao. Msaada bado unafanya kazi.',
        'not-found'    => 'Mazungumzo hayo hayapatikani tena. Anza swali jipya.',
        'read-only'    => 'Kampuni hii iko katika hali ya kusoma tu kwa sasa, kwa hiyo Ask DEKA haiwezi kuhifadhi swali lako.',
    ],

    'conversations' => [
        'title' => 'Maswali yako ya Ask DEKA',
        'kept'  => 'Mazungumzo huhifadhiwa kwa siku :days baada ya ujumbe wa mwisho.',
        'empty' => 'Bado hujauliza chochote. Tumia kitufe cha Ask DEKA kwenye upau wa juu.',
    ],

    'settings' => [
        'title'            => 'Ask DEKA',
        'saved'            => 'Imehifadhiwa.',
        'on'               => 'Imewashwa',
        'off'              => 'Imezimwa',
        'provider'         => 'Huduma ya AI',
        'provider-ready'   => 'Tayari',
        'provider-missing' => 'Hakuna huduma ya AI iliyowekwa bado, kwa hivyo Ask DEKA inajibu kwa makala za mwongozo zinazolingana tu. Wasiliana na msaada wa DEKA ili kuongeza moja.',
        'usage'            => 'Matumizi mwezi huu',
        'usage-value'      => ':used kati ya tokeni :budget',
        'status-help'      => 'Ikiwashwa, kila mtu katika kampuni hii ambaye jukumu lake linaruhusu ataona kitufe cha Ask DEKA kwenye upau wa juu. Maswali na maandishi ya mwongozo hutumwa kwa huduma ya AI ili kuandika jibu.',
        'data-help'        => 'Ask DEKA inaweza pia kujibu kuhusu takwimu za kampuni hii, kama ankara zilizopitwa na muda, uwasilishaji uliochelewa na maagizo ya ununuzi yanayosubiri bidhaa. Takwimu hizo hutumwa kwa huduma ya AI. Kila mtu anaona tu takwimu ambazo jukumu lake linaruhusu.',
        'data-off'         => 'Hairuhusiwi. Ask DEKA inajibu kutoka kwenye mwongozo pekee.',
        'data-on'          => 'Imeruhusiwa na :name tarehe :date.',

        'sections' => [
            'status' => 'Hali',
            'data'   => 'Maswali kuhusu takwimu zenu',
        ],

        'actions' => [
            'enable'                 => 'Washa',
            'enable-description'     => 'Maswali yanayoandikwa kwenye Ask DEKA, na makala za mwongozo zinazotumika kuyajibu, yatatumwa kwa huduma ya AI.',
            'disable'                => 'Zima',
            'allow-data'             => 'Ruhusu maswali kuhusu takwimu zetu',
            'allow-data-description' => 'Takwimu za kampuni hii (idadi na jumla, kamwe si majina wala maelezo) zitatumwa kwa huduma ya AI mtu anapoziuliza. Ridhaa yako inarekodiwa pamoja na jina lako na tarehe. Unaweza kuisimamisha wakati wowote.',
            'stop-data'              => 'Simamisha maswali kuhusu takwimu zetu',
        ],
    ],

    'usage' => [
        'title'     => 'Matumizi ya Ask DEKA',
        'running'   => 'Ask DEKA inafanya kazi.',
        'paused'    => 'Ask DEKA imesimamishwa kwa kampuni zote.',
        'providers' => 'Huduma za AI zenye ufunguo, kwa mpangilio zinavyojaribiwa: :providers',
        'empty'     => 'Hakuna kampuni iliyowasha Ask DEKA bado.',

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
            'pause-description' => 'Hakuna kampuni itakayoweza kuuliza maswali hadi Ask DEKA irejeshwe. Tumia wakati wa hitilafu ya huduma ya AI.',
            'resume'            => 'Rejesha',
        ],
    ],
];
