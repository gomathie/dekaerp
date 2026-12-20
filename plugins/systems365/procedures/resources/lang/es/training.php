<?php

return [
    'navigation' => 'Itinerarios',
    'new'        => 'Nuevo itinerario',

    'form' => [
        'name'            => 'Nombre',
        'description'     => 'Para qué sirve este itinerario',
        'procedures'      => 'Procedimientos, en orden',
        'procedures-help' => 'Solo procedimientos publicados. Arrastre para cambiar el orden.',
        'procedure'       => 'Procedimiento',
        'add-procedure'   => 'Añadir un procedimiento',
        'roles'           => 'Roles',
        'roles-help'      => 'Todas las personas de esta empresa con uno de estos roles.',
        'users'           => 'Personas',
    ],

    'table' => [
        'name'       => 'Itinerario',
        'procedures' => 'Procedimientos',
        'people'     => 'Asignado a',
        'empty'      => 'Todavía no hay itinerarios.',
    ],

    'team' => [
        'title'       => 'Progreso del equipo',
        'person'      => 'Persona',
        'progress'    => ':done de :total',
        'started'     => 'Empezó el :date',
        'not-started' => 'Sin empezar',
        'no-access'   => 'Sin acceso a los procedimientos',
        'nobody'      => 'Todavía no hay nadie asignado.',
    ],

    'library' => [
        'your-training' => 'Su formación',
        'team-training' => 'Formación del equipo',
        'progress'      => ':done de :total leídos',
        'next'          => 'Siguiente: :title',
        'finished'      => 'Terminado',
        'people'        => '{1} :count persona|[0,*] :count personas',
        'manage'        => 'Gestionar itinerarios',
    ],

    'read' => [
        'confirm'   => 'He leído esto',
        'confirmed' => 'Gracias. Su lectura ha quedado registrada.',
        'already'   => 'Ya leyó esta versión.',
    ],

    'saved'   => 'Itinerario guardado.',
    'deleted' => 'Itinerario eliminado.',

    'dropped-title' => 'Se omitieron algunas personas o roles',
    'dropped'       => 'Ya no se pueden asignar aquí: :names. Guarde el itinerario para quitarlos.',

    'errors' => [
        'not-allowed'         => 'No puede gestionar itinerarios de formación en esta empresa.',
        'track-not-found'     => 'Este itinerario ya no existe.',
        'name'                => 'Dé al itinerario un nombre de 255 caracteres como máximo.',
        'description'         => 'Limite la descripción a 2000 caracteres.',
        'too-many'            => 'Son demasiados para un solo itinerario.',
        'procedure-not-found' => 'Elija solo procedimientos publicados de esta empresa.',
        'role-not-found'      => 'Elija solo roles que existan en esta empresa.',
        'user-not-member'     => 'Elija solo miembros activos de esta empresa.',
        'not-in-track'        => 'Este procedimiento no está en ninguno de sus itinerarios.',
        'changed'             => 'Este procedimiento cambió mientras lo leía. Léalo de nuevo y confirme.',
    ],
];
