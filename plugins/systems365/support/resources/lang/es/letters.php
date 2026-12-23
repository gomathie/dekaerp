<?php

return [
    'model-label'        => 'Carta',
    'plural-model-label' => 'Cartas',
    'navigation'         => 'Cartas',
    'tabs'               => [
        'letters'   => 'Cartas',
        'templates' => 'Plantillas',
    ],
    'actions'            => [
        'new-letter'   => 'Nueva carta',
        'new-template' => 'Nueva plantilla',
        'download'     => 'Descargar PDF',
    ],
    'form'               => [
        'template'          => 'Empezar desde una plantilla',
        'template-help'     => 'Rellena el tipo, el asunto y el texto. Puede cambiarlos.',
        'type'              => 'Tipo',
        'date'              => 'Fecha',
        'subject'           => 'Asunto',
        'template-name'     => 'Nombre de la plantilla',
        'recipient-name'    => 'Destinatario',
        'recipient-address' => 'Dirección del destinatario',
        'body'              => 'Texto',
    ],
    'table'              => [
        'number' => 'Número',
    ],
    'pdf'                => [
        'to'   => 'Para',
        'date' => 'Fecha',
    ],
    'refused'            => 'No puede gestionar las cartas de esta empresa.',
    'incomplete'         => 'Elija un tipo y escriba un asunto.',
    'template-not-found' => 'Esa plantilla no existe en esta empresa.',
];
