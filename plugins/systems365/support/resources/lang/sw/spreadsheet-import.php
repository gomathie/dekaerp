<?php

return [
    'errors' => [
        'unknown-source'  => 'Chanzo hiki cha faili hakitumiki.',
        'empty'           => 'Faili ni tupu.',
        'no-columns'      => 'Hakuna safu wima inayojulikana iliyopatikana kwenye mstari wa kwanza. Safu wima zinazotarajiwa: :columns.',
        'missing-columns' => 'Safu wima hizi za lazima hazipo: :columns.',
        'max-rows'        => 'Mistari :max ya kwanza tu ndiyo imesomwa. Gawanya faili na upakie iliyobaki.',
        'formula'         => 'Safu :row: kisanduku :column kinaanza kama fomula ya lahajedwali na hakikuingizwa.',
        'row'             => 'Safu :row: :reason',
    ],

    'action' => [
        'label'          => 'Ingiza',
        'heading'        => 'Ingiza kutoka lahajedwali',
        'description'    => 'Pakia kiolezo cha DEKA, faili kutoka ERPNext au Odoo (CSV au Excel), hadi mistari :max. Mistari yenye tatizo inarukwa na kuorodheshwa kwa namba.',
        'submit'         => 'Ingiza',
        'source'         => 'Faili linatoka',
        'file'           => 'Faili',
        'file-helper'    => 'Safu wima za lazima: :columns.',
        'download-csv'   => 'Pakua kiolezo (CSV)',
        'download-excel' => 'Pakua kiolezo (Excel)',

        'sources' => [
            'deka'    => 'Kiolezo cha DEKA',
            'erpnext' => 'Faili kutoka ERPNext',
            'odoo'    => 'Faili kutoka Odoo',
        ],

        'notifications' => [
            'unreadable'       => 'Faili lililopakiwa halikuweza kusomwa.',
            'refused'          => 'Huruhusiwi kuingiza rekodi hizi katika kampuni hii.',
            'nothing-imported' => 'Hakuna kilichoingizwa.',
            'imported'         => 'Rekodi :count zimeingizwa.',
            'skipped'          => 'Mistari :count imerukwa:',
            'more-errors'      => '… na :count zaidi.',
        ],
    ],
];
