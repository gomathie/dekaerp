<?php

return [
    'title'           => 'Kumbukumbu ya shughuli',
    'navigation'      => 'Kumbukumbu ya shughuli',
    'group'           => 'Jumla',
    'system'          => 'Mfumo',
    'by-support'      => ':name (na msaada wa DEKA: :support)',
    'export'          => 'Hamisha',
    'export-complete' => 'Faili ya kumbukumbu ya shughuli iko tayari: safu :count.',

    'columns' => [
        'when'    => 'Lini',
        'who'     => 'Nani',
        'record'  => 'Rekodi',
        'action'  => 'Kitendo',
        'changes' => 'Mabadiliko',
    ],

    'filters' => [
        'record-type' => 'Aina ya rekodi',
        'from'        => 'Kuanzia',
        'until'       => 'Hadi',
    ],

    'events' => [
        'created'                        => 'Imeundwa',
        'updated'                        => 'Imebadilishwa',
        'deleted'                        => 'Imefutwa',
        'soft_deleted'                   => 'Imewekwa kumbukumbu',
        'hard_deleted'                   => 'Imefutwa',
        'restored'                       => 'Imerejeshwa',
        'reset'                          => 'Imerudishwa kuwa rasimu',
        'cancelled'                      => 'Imeghairiwa',
        'security-impersonation_started' => 'Kuingia kwa msaada kumeanza',
        'security-impersonation_ended'   => 'Kuingia kwa msaada kumeisha',
        'impersonation'                  => 'Kuingia kwa msaada',
    ],

    'impersonation-endings' => [
        'ended'   => 'Kumesitishwa na msimamizi',
        'expired' => 'Muda umekwisha (dakika 60)',
        'invalid' => 'Kumesitishwa: ruhusa haipo tena',
        'logout'  => 'Kumesitishwa wakati wa kutoka',
    ],
];
