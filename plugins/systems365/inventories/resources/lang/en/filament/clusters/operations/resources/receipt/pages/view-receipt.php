<?php

return [
    'header-actions' => [
        'import' => [
            'label'          => 'Import lot / serial numbers',
            'heading'        => 'Import lot / serial numbers',
            'description'    => 'Choose a tracked receipt line, then paste rows or upload a CSV/XLS/XLSX file up to 2 MiB. Maximum :max rows. Existing numbers stay on the receipt.',
            'submit'         => 'Import numbers',
            'line'           => 'Receipt line',
            'paste'          => 'Paste rows',
            'paste-help'     => 'Use one row per number: number, quantity, expiration_date. The heading row is optional.',
            'file'           => 'Spreadsheet',
            'template-csv'   => 'Download CSV template',
            'template-excel' => 'Download Excel template',
            'unreadable'     => 'The uploaded file could not be read.',
            'title'          => 'Receipt numbers imported',
            'success'        => ':count rows added to :line. Total numbered quantity: :quantity :unit.',
            'over'           => 'Over receipt: :over :unit above the planned :planned :unit. The receipt remains open for review.',
        ],

        'print' => [
            'label' => 'Print',
        ],

        'delete' => [
            'notification' => [
                'success' => [
                    'title' => 'Receipt Deleted',
                    'body'  => 'The receipt has been deleted successfully.',
                ],

                'error' => [
                    'title' => 'Receipt could not be deleted',
                    'body'  => 'The Receipt cannot be deleted because it is currently in use.',
                ],
            ],
        ],
    ],
];
