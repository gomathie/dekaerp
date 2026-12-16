<?php

return [
    'errors' => [
        'unknown-source'  => 'This file source is not supported.',
        'empty'           => 'The file is empty.',
        'no-columns'      => 'No known column was found in the first row. Expected columns: :columns.',
        'missing-columns' => 'These required columns are missing: :columns.',
        'max-rows'        => 'Only the first :max rows were read. Split the file and upload the rest.',
        'formula'         => 'Row :row: the :column cell starts like a spreadsheet formula and was not imported.',
        'row'             => 'Row :row: :reason',
    ],

    'action' => [
        'label'          => 'Import',
        'heading'        => 'Import from a spreadsheet',
        'description'    => 'Upload a DEKA template, an ERPNext export or an Odoo export (CSV or Excel), up to :max rows. Rows with a problem are skipped and listed by row number.',
        'submit'         => 'Import',
        'source'         => 'The file comes from',
        'file'           => 'File',
        'file-helper'    => 'Required columns: :columns.',
        'download-csv'   => 'Download the template (CSV)',
        'download-excel' => 'Download the template (Excel)',

        'sources' => [
            'deka'    => 'DEKA template',
            'erpnext' => 'ERPNext export',
            'odoo'    => 'Odoo export',
        ],

        'notifications' => [
            'unreadable'      => 'The uploaded file could not be read.',
            'refused'         => 'You are not allowed to import these records in this company.',
            'nothing-imported' => 'Nothing was imported.',
            'imported'        => ':count record(s) imported.',
            'skipped'         => ':count row(s) skipped:',
            'more-errors'     => '… and :count more.',
        ],
    ],
];
