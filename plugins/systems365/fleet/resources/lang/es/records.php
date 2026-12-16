<?php

return [
    'navigation' => [
        'documents' => 'Documentos',
        'fuel'      => 'Registro de combustible',
        'services'  => 'Registro de servicios',
    ],

    'models' => [
        'document'      => 'Documento',
        'fuel-entry'    => 'Carga de combustible',
        'service-entry' => 'Servicio',
    ],

    'fields' => [
        'subject'           => 'Para',
        'subject-vehicle'   => 'Vehículo',
        'subject-driver'    => 'Conductor',
        'vehicle'           => 'Vehículo',
        'driver'            => 'Conductor',
        'type'              => 'Tipo',
        'number'            => 'Número',
        'issued-at'         => 'Emitido o inicio',
        'expires-at'        => 'Vence o fin',
        'expires-at-helper' => 'Déjelo vacío si no vence.',
        'file'              => 'Escaneo o foto',
        'open-file'         => 'Abrir',
        'notes'             => 'Notas',
        'contract'          => 'Costo del contrato',
        'contract-helper'   => 'Para un leasing, alquiler o seguro pagado cada mes o cada año. Si la empresa usa Logística, cada periodo se registra como gasto del vehículo.',
        'recurring-amount'  => 'Importe por periodo',
        'period'            => 'Cada',
        'company'           => 'Empresa',
        'filled-at'         => 'Fecha de carga',
        'fuel-type'         => 'Combustible',
        'litres'            => 'Litros',
        'amount'            => 'Importe pagado',
        'odometer'          => 'Odómetro (km)',
        'odometer-helper'   => 'La lectura del tablero. No puede ser menor que la última lectura.',
        'station'           => 'Estación',
        'receipt'           => 'Recibo',
        'co2'               => 'CO2 (kg)',
        'consumption'       => 'L/100 km',
        'consumption-help'  => 'Litros cargados desde la última carga con lectura del odómetro, por cada 100 km. Exacto cuando ambas cargas fueron de tanque lleno.',
        'expense'           => 'Registrado como gasto',
        'serviced-at'       => 'Fecha',
        'description'       => 'Trabajo realizado',
        'vendor'            => 'Taller',
        'started-at'        => 'Desde',
        'ended-at'          => 'Hasta',
        'planned'           => 'Planificado',
        'trip'              => 'Viaje',
    ],

    'status' => [
        'expired'   => 'Vencido',
        'expiring'  => 'Vence pronto',
        'valid'     => 'Vigente',
        'no-expiry' => 'No vence',
    ],

    'filters' => [
        'attention' => 'Requiere atención',
    ],

    'widget' => [
        'expired'              => 'Documentos vencidos',
        'expired-description'  => 'Aún no reemplazados por uno más reciente',
        'expiring'             => 'Vencen pronto',
        'expiring-description' => 'Dentro del plazo de alerta de los ajustes de Flota',
        'missing'              => 'Sin documentos',
        'missing-description'  => 'Vehículos y conductores activos sin ningún documento',
    ],

    'overview' => [
        'expired'  => '{1} :count documento de vehículo o conductor vencido|[2,*] :count documentos de vehículo o conductor vencidos',
        'expiring' => '{1} :count documento de vehículo o conductor vence pronto|[2,*] :count documentos de vehículo o conductor vencen pronto',
    ],

    'checker' => [
        'expired'  => ':subject: :type venció el :date.',
        'expiring' => ':subject: :type vence el :date.',
        'vehicle'  => 'Vehículo :name',
        'driver'   => 'Conductor :name',
    ],

    'assignments' => [
        'title'       => 'Conductores',
        'current'     => 'Conductor actual',
        'nobody'      => 'Nadie asignado',
        'assign'      => 'Asignar conductor',
        'plan'        => 'Planificar un conductor',
        'from'        => 'Toma el relevo el',
        'start'       => 'Empezar ahora',
        'end'         => 'Terminar',
        'planned'     => 'Planificado',
        'on-the-road' => 'Sigue conduciendo',
        'saved'       => 'Historial de conductores guardado',
    ],

    'odometer' => [
        'title'   => 'Odómetro y conductor',
        'empty'   => 'Todavía no hay lecturas del odómetro.',
        'at'      => 'Cuándo',
        'source'  => 'Origen',
        'sources' => [
            'fuel'    => 'Combustible',
            'service' => 'Servicio',
            'booking' => 'Reserva',
            'trip'    => 'Viaje',
        ],
    ],

    'settings' => [
        'section'           => 'Documentos',
        'alert-days'        => 'Avisar antes del vencimiento (días)',
        'alert-days-helper' => 'Un documento que vence dentro de estos días aparece como que vence pronto.',
    ],

    'errors' => [
        'document-one-subject'          => 'Elija un vehículo o un conductor para este documento.',
        'document-type-mismatch'        => 'Este tipo de documento no corresponde a ese vehículo o conductor.',
        'document-expires-before-issue' => 'La fecha de vencimiento no puede ser anterior a la de emisión.',
        'contract-not-allowed'          => 'No puede fijar ni cambiar importes de contrato.',
        'contract-amount'               => 'El importe por periodo debe ser mayor que cero.',
        'contract-period'               => 'Elija con qué frecuencia se paga el contrato.',
        'file-type'                     => 'Suba un archivo PDF, JPEG, PNG o WebP de 10 MB como máximo.',
        'assignment-open'               => ':driver sigue conduciendo este vehículo. Termine eso primero.',
        'assignment-ends-before-start'  => 'El fin no puede ser anterior al inicio.',
        'assignment-future'             => 'Ese momento está en el futuro. Use Planificar un conductor para un conductor futuro.',
        'other-company'                 => 'Ese registro pertenece a una empresa en la que usted no trabaja.',
        'vehicle-required'              => 'Elija primero un vehículo.',
        'fuel-type'                     => 'Elija el combustible.',
        'service-description'           => 'Describa el trabajo realizado.',
        'date-in-future'                => 'La fecha no puede estar en el futuro.',
        'number'                        => 'Introduzca un número de al menos :min.',
        'odometer-invalid'              => 'Introduzca una lectura válida del odómetro en km.',
        'odometer-lower'                => 'La lectura de :reading km es menor que la última, :last km el :date (:source). Revise el número.',
        'cost-has-expense'              => 'Esta entrada está registrada como gasto de Logística, así que no se puede eliminar aquí.',
    ],

    'enums' => [
        'document-type' => [
            'insurance'      => 'Seguro',
            'roadworthiness' => 'Inspección técnica',
            'permit'         => 'Permiso',
            'contract'       => 'Contrato de leasing o alquiler',
            'other'          => 'Otro',
            'licence'        => 'Licencia de conducir',
            'medical'        => 'Certificado médico',
        ],
        'contract-period' => [
            'monthly' => 'Mes',
            'yearly'  => 'Año',
        ],
        'fuel-type' => [
            'diesel' => 'Diésel',
            'petrol' => 'Gasolina',
            'lpg'    => 'GLP',
        ],
    ],
];
