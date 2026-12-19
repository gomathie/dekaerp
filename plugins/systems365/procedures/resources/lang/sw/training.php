<?php

return [
    'navigation' => 'Mafunzo',
    'new'        => 'Mafunzo mapya',

    'form' => [
        'name'            => 'Jina',
        'description'     => 'Mafunzo haya ni ya nini',
        'procedures'      => 'Taratibu, kwa mpangilio',
        'procedures-help' => 'Taratibu zilizochapishwa pekee. Buruta ili kubadilisha mpangilio.',
        'procedure'       => 'Utaratibu',
        'add-procedure'   => 'Ongeza utaratibu',
        'roles'           => 'Majukumu',
        'roles-help'      => 'Kila mtu katika kampuni hii mwenye mojawapo ya majukumu haya.',
        'users'           => 'Watu',
    ],

    'table' => [
        'name'       => 'Mafunzo',
        'procedures' => 'Taratibu',
        'people'     => 'Waliopangiwa',
        'empty'      => 'Bado hakuna mafunzo.',
    ],

    'team' => [
        'title'       => 'Maendeleo ya timu',
        'person'      => 'Mtu',
        'progress'    => ':done kati ya :total',
        'started'     => 'Alianza :date',
        'not-started' => 'Hajaanza',
        'no-access'   => 'Hana ruhusa ya kuona taratibu',
        'nobody'      => 'Bado hakuna aliyepangiwa.',
    ],

    'library' => [
        'your-training' => 'Mafunzo yako',
        'team-training' => 'Mafunzo ya timu',
        'progress'      => 'Umesoma :done kati ya :total',
        'next'          => 'Inayofuata: :title',
        'finished'      => 'Imekamilika',
        'people'        => '{1} mtu :count|[0,*] watu :count',
        'manage'        => 'Simamia mafunzo',
    ],

    'read' => [
        'confirm'   => 'Nimesoma hii',
        'confirmed' => 'Asante. Usomaji wako umerekodiwa.',
        'already'   => 'Umesoma toleo hili.',
    ],

    'saved'   => 'Mafunzo yamehifadhiwa.',
    'deleted' => 'Mafunzo yamefutwa.',

    'dropped-title' => 'Baadhi ya watu au majukumu yameachwa',
    'dropped'       => 'Hawa hawawezi tena kupangiwa hapa: :names. Hifadhi mafunzo ili kuwaondoa.',

    'errors' => [
        'not-allowed'         => 'Huwezi kusimamia mafunzo katika kampuni hii.',
        'track-not-found'     => 'Mafunzo haya hayapo tena.',
        'name'                => 'Yape mafunzo jina lisilozidi herufi 255.',
        'description'         => 'Maelezo yasizidi herufi 2000.',
        'too-many'            => 'Hiyo ni mingi mno kwa mafunzo mamoja.',
        'procedure-not-found' => 'Chagua taratibu zilizochapishwa za kampuni hii pekee.',
        'role-not-found'      => 'Chagua majukumu yaliyopo katika kampuni hii pekee.',
        'user-not-member'     => 'Chagua wanachama hai wa kampuni hii pekee.',
        'not-in-track'        => 'Utaratibu huu haupo katika mafunzo yako yoyote.',
        'changed'             => 'Utaratibu huu umebadilika ulipokuwa ukiusoma. Usome tena, kisha thibitisha.',
    ],
];
