<?php

return [
    'export-pdf'  => 'Export to PDF',
    'filters'     => 'Filters: :filters',
    'no-filters'  => 'Filters: none, every record',
    'printed'     => 'Printed :date by :user',
    'page'        => 'Page',
    'total'       => 'Total',
    'group-total' => ':group: subtotal',
    'empty'       => 'No records match these filters.',
    'yes'         => 'Yes',

    'too-many' => [
        'title' => 'Too many rows for one PDF',
        'body'  => 'This report has :count rows and a PDF holds up to :max. Narrow the filters, or use Export to Excel, which has no limit.',
    ],

    'period' => [
        'label'     => 'Period',
        'indicator' => 'Period: :from to :until',
    ],

    'on-demand' => [
        'show'             => 'Generate report',
        'heading'          => 'Choose your filters, then generate the report',
        'description'      => 'Set the period and other filters above, pick a grouping if you want one, and click Generate report. Export to Excel or PDF once it is generated.',
        'form-description' => 'Set the period and other filters above, then click Generate report. Export to Excel or PDF once it is generated. Changing a filter asks you to generate it again.',
    ],
];
