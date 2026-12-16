<?php

return [
    'title'           => 'Registro de actividad',
    'navigation'      => 'Registro de actividad',
    'group'           => 'General',
    'system'          => 'Sistema',
    'by-support'      => ':name (por el soporte de DEKA: :support)',
    'export'          => 'Exportar',
    'export-complete' => 'La exportación del registro de actividad está lista: :count filas.',

    'columns' => [
        'when'    => 'Cuándo',
        'who'     => 'Quién',
        'record'  => 'Registro',
        'action'  => 'Acción',
        'changes' => 'Cambios',
    ],

    'filters' => [
        'record-type' => 'Tipo de registro',
        'from'        => 'Desde',
        'until'       => 'Hasta',
    ],

    'events' => [
        'created'                        => 'Creado',
        'updated'                        => 'Modificado',
        'deleted'                        => 'Eliminado',
        'soft_deleted'                   => 'Archivado',
        'hard_deleted'                   => 'Eliminado',
        'restored'                       => 'Restaurado',
        'reset'                          => 'Devuelto a borrador',
        'cancelled'                      => 'Cancelado',
        'security-impersonation_started' => 'Acceso de soporte iniciado',
        'security-impersonation_ended'   => 'Acceso de soporte finalizado',
        'impersonation'                  => 'Accesos de soporte',
    ],

    'impersonation-endings' => [
        'ended'   => 'Finalizado por el administrador',
        'expired' => 'Tiempo agotado (60 minutos)',
        'invalid' => 'Finalizado: acceso ya no permitido',
        'logout'  => 'Finalizado al cerrar sesión',
    ],
];
