<?php

return [
    'error'     => 'Error :code',
    'dashboard' => 'Ir al panel',
    'back'      => 'Volver',
    'sign-in'   => 'Iniciar sesión',
    'retry'     => 'Intentar de nuevo',
    'reference' => 'Referencia para soporte: :id',

    '401' => [
        'title' => 'Inicie sesión',
        'body'  => 'No ha iniciado sesión o su sesión ha terminado. Inicie sesión para continuar donde lo dejó.',
    ],
    '403' => [
        'title' => 'No tiene acceso a esta página',
        'body'  => 'Su rol, o el plan de su empresa, no la incluye. Pida al administrador de su empresa si la necesita.',
    ],
    '404' => [
        'title' => 'No encontramos esa página',
        'body'  => 'Puede que el enlace sea antiguo, o que el registro se haya eliminado o pertenezca a otra empresa.',
    ],
    '419' => [
        'title' => 'Esta página ha caducado',
        'body'  => 'Por su seguridad, una página abierta mucho tiempo caduca. Vuelva atrás, actualice la página e inténtelo de nuevo.',
    ],
    '429' => [
        'title' => 'Demasiadas solicitudes',
        'body'  => 'Se enviaron muchas solicitudes en poco tiempo. Espere un minuto y vuelva a intentarlo.',
    ],
    '500' => [
        'title' => 'Algo salió mal por nuestra parte',
        'body'  => 'Ya nos han avisado y lo estamos revisando. Inténtelo de nuevo en un momento.',
    ],
    '503' => [
        'title' => 'DEKA se está actualizando',
        'body'  => 'Estamos instalando una actualización. Suele tardar unos minutos. Esta página volverá a funcionar en breve.',
    ],
];
