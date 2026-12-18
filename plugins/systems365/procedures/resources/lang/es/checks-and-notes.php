<?php

return [
    'note-state' => [
        'open'      => 'Abierta',
        'used'      => 'Añadida a los pasos',
        'dismissed' => 'Descartada',
    ],

    'checks' => [
        'mark'             => 'Marcar como aún correcto',
        'mark-heading'     => '¿Este procedimiento sigue siendo correcto?',
        'mark-description' => 'La próxima revisión se cuenta desde hoy.',
        'marked'           => 'Marcado como aún correcto.',
        'not-allowed'      => 'Solo el responsable o un editor puede marcar este procedimiento como revisado.',
        'not-published'    => 'Solo se puede revisar un procedimiento publicado.',
        'checked-by'       => 'Revisado por :name el :date',
        'checked-on'       => 'Revisado el :date',
    ],

    'notes' => [
        'add'             => 'Añadir una nota',
        'add-heading'     => 'Añadir una nota a este paso',
        'add-description' => 'Cuente a los editores lo que aprendió al hacerlo. Ellos deciden si entra en los pasos.',
        'send'            => 'Enviar nota',
        'body'            => '¿Qué deben saber los editores?',
        'photo'           => 'Foto (opcional)',
        'sent'            => 'Gracias. Los editores verán su nota.',
        'not-allowed'     => 'No puede añadir notas a este procedimiento.',
        'archived'        => 'Este procedimiento está archivado y ya no admite notas.',
        'not-editor'      => 'Solo un editor de esta empresa puede gestionar las notas de campo.',
        'not-found'       => 'Esta nota ya no existe.',
        'already-handled' => 'Esta nota ya fue gestionada.',
        'body-length'     => 'Escriba una nota de :max caracteres como máximo.',
        'too-many'        => 'Ha añadido muchas notas en la última hora. Inténtelo más tarde.',
        'title'           => 'Notas de campo (:count)',
        'someone'         => 'Alguien',
        'on-step'         => 'En el paso :step',
        'on-procedure'    => 'En el procedimiento',
        'view-photo'      => 'Ver foto',
        'use'             => 'Añadir a los pasos',
        'dismiss'         => 'Descartar',
        'dismiss-heading' => '¿Descartar esta nota?',
        'dismissed'       => 'Nota descartada.',
    ],

    'overview' => [
        'label'             => 'Procedimientos',
        'overdue'           => 'Revisiones atrasadas',
        'due-soon'          => 'Revisiones esta semana',
        'notes'             => 'Notas de campo por revisar',
        'attention-overdue' => '{1} :count procedimiento con revisión atrasada|[0,*] :count procedimientos con revisión atrasada',
        'attention-notes'   => '{1} :count nota de campo por revisar|[0,*] :count notas de campo por revisar',
    ],

    'review' => [
        'title'   => 'Por revisar',
        'overdue' => 'Revisión atrasada',
        'notes'   => '{1} :count nota de campo|[0,*] :count notas de campo',
    ],
];
