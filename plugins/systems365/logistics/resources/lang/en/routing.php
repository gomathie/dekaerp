<?php

return [
    'relation' => [
        'title'   => 'Stops',
        'columns' => [
            'sequence' => 'Order',
            'type'     => 'Type',
            'shipment' => 'Shipment',
            'place'    => 'Place',
            'distance' => 'Distance (km)',
            'eta'      => 'Expected arrival',
            'locked'   => 'Locked',
            'state'    => 'State',
        ],
    ],

    'actions' => [
        'planRoute' => [
            'label'        => 'Plan distances',
            'heading'      => 'Plan distances and arrival times',
            'description'  => 'Asks the routing server for the distance and driving time between the stops in their current order.',
            'notification' => 'Distances and arrival times planned.',
        ],
        'optimiseRoute' => [
            'label'        => 'Suggest stop order',
            'heading'      => 'Suggest a shorter stop order',
            'description'  => 'Reorders the stops that are not locked or visited, keeping every pick-up before its delivery, then plans distances.',
            'notification' => 'Stops reordered and planned.',
        ],
        'moveUp' => [
            'label'        => 'Move up',
            'notification' => 'Stop moved up.',
        ],
        'moveDown' => [
            'label'        => 'Move down',
            'notification' => 'Stop moved down.',
        ],
        'lock' => [
            'label'        => 'Lock',
            'notification' => 'Stop locked in place.',
        ],
        'unlock' => [
            'label'        => 'Unlock',
            'notification' => 'Stop unlocked.',
        ],
        'editLeg' => [
            'label'         => 'Distance and position',
            'distance'      => 'Distance from the previous stop (km)',
            'distance-help' => 'Entered by hand. The trip\'s planned distance is the sum of its stops.',
            'latitude'      => 'Latitude',
            'longitude'     => 'Longitude',
            'notification'  => 'Stop saved.',
        ],
    ],

    'refused' => 'This could not be done',

    'fields' => [
        'planned-distance' => 'Planned distance (km)',
        'planned-duration' => 'Planned driving time (minutes)',
        'routing-source'   => 'Planned by',
    ],

    'settings' => [
        'section'               => 'Route planning',
        'description'           => 'Stops can always be ordered and measured by hand. A routing server adds planned distances, arrival times and a suggested stop order.',
        'provider'              => 'Route planning',
        'osrm-url'              => 'Routing server address',
        'osrm-url-help'         => 'An HTTPS address of your own OSRM server. Leave empty to use the platform\'s server, if one is set.',
        'platform-server'       => 'The platform\'s routing server is used.',
        'geoapify-key'          => 'Geoapify API key',
        'geoapify-key-help'     => 'Create a key at geoapify.com. It is stored encrypted and never shown again. Leave empty to keep the saved key.',
        'geoapify-key-saved'    => 'A key is saved. Type a new one to replace it.',
        'geoapify-platform-key' => 'The platform\'s Geoapify key is used.',
        'geoapify-mode'         => 'Vehicle type for routes',
        'geoapify-modes'        => [
            'drive'                 => 'Car or van',
            'light_truck'           => 'Light truck (3.5 t)',
            'medium_truck'          => 'Medium truck (7.5 t)',
            'truck'                 => 'Truck (22 t)',
            'heavy_truck'           => 'Heavy truck (40 t)',
            'long_truck'            => 'Long truck (34 m)',
            'truck_dangerous_goods' => 'Truck with dangerous goods',
        ],
    ],

    'refusals' => [
        'no-neighbour'            => 'There is no stop to swap with in that direction.',
        'stop-locked'             => 'A locked stop cannot be moved. Unlock it first.',
        'stop-visited'            => 'A stop that was already visited cannot be moved.',
        'delivery-before-pickup'  => 'A delivery cannot come before the pick-up of the same shipment.',
        'negative-distance'       => 'A distance cannot be negative.',
        'bad-coordinates'         => 'Enter both latitude and longitude, within their valid ranges.',
        'manual-cannot-plan'      => 'This company plans routes by hand. Choose a routing server in the Logistics settings first.',
        'too-few-stops'           => 'A trip needs at least two stops to plan a route.',
        'missing-coordinates'     => 'These stops have no position yet: :stops.',
        'locked-order-impossible' => 'The locked stops leave no order that keeps every pick-up before its delivery.',
        'not-on-trip'             => 'That stop is not on a trip.',
        'trip-closed'             => 'The route of a finished or cancelled trip cannot change.',
        'provider-unreachable'    => 'The routing server could not be reached. Try again later.',
        'provider-failed'         => 'The routing server could not plan this route.',
        'too-many-stops'          => 'The routing server plans at most :max stops at a time.',
        'url-not-https'           => 'The routing server address must start with https://.',
        'url-has-credentials'     => 'The routing server address cannot contain a user name or password.',
        'url-demo-server'         => 'The public OSRM demo server is not for production use. Use your own server.',
        'url-not-public'          => 'The routing server address must be a public internet address.',
        'osrm-needs-url'          => 'Enter the routing server address.',
        'geoapify-needs-key'      => 'Enter the Geoapify API key.',
        'geoapify-key-format'     => 'A Geoapify API key has only letters, digits, dashes and underscores.',
        'geoapify-test-failed'    => 'The key could not be checked with Geoapify, so nothing was saved. :reason',
        'geoapify-key-refused'    => 'Geoapify refused the API key. Check the key and your Geoapify plan.',
    ],

    'integration' => [
        'title'              => 'Geoapify (route planning)',
        'description'        => 'DEKA\'s own Geoapify key, used by every company that plans routes with Geoapify and has no key of its own.',
        'status'             => 'Key',
        'status-saved'       => 'Saved here',
        'status-environment' => 'From the server environment',
        'status-none'        => 'Not set',
        'tested-at'          => 'Last checked',
        'key'                => 'Geoapify API key',
        'key-help'           => 'The key is checked with one call to Geoapify before it is saved. It is stored encrypted and never shown again.',
        'saved'              => 'Geoapify key checked and saved',
        'removed'            => 'Geoapify key removed',

        'actions' => [
            'set'                => 'Set key',
            'remove'             => 'Remove key',
            'remove-description' => 'Companies without their own key fall back to the server environment key, or to hand planning if there is none.',
        ],
    ],
];
