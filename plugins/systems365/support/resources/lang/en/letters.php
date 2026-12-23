<?php

return [
    'model-label'        => 'Letter',
    'plural-model-label' => 'Letters',
    'navigation'         => 'Letters',
    'tabs'               => [
        'letters'   => 'Letters',
        'templates' => 'Templates',
    ],
    'actions'            => [
        'new-letter'   => 'New letter',
        'new-template' => 'New template',
        'download'     => 'Download PDF',
    ],
    'form'               => [
        'template'          => 'Start from a template',
        'template-help'     => 'Fills in the type, subject and text. You can change them.',
        'type'              => 'Type',
        'date'              => 'Date',
        'subject'           => 'Subject',
        'template-name'     => 'Template name',
        'recipient-name'    => 'Recipient',
        'recipient-address' => 'Recipient address',
        'body'              => 'Text',
    ],
    'table'              => [
        'number' => 'Number',
    ],
    'pdf'                => [
        'to'   => 'To',
        'date' => 'Date',
    ],
    'refused'            => 'You may not manage letters in this company.',
    'incomplete'         => 'Choose a type and write a subject.',
    'template-not-found' => 'That template was not found in this company.',
];
