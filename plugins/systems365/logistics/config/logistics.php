<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Uninstall with data
    |--------------------------------------------------------------------------
    |
    | Uninstalling the plugin drops every logistics table. While any shipment
    | exists, uninstall is refused (from the Plugins page and the console) unless
    | this is explicitly switched on. Back up the database before enabling it.
    |
    */

    'allow_uninstall_with_data' => (bool) env('LOGISTICS_ALLOW_UNINSTALL_WITH_DATA', false),

    /*
    |--------------------------------------------------------------------------
    | Stop link (POD capture)
    |--------------------------------------------------------------------------
    |
    | The public POD capture route is throttled on two keys at once. The token
    | is the primary one: this is a multi-tenant application and drivers share
    | mobile carrier NAT addresses, so keying only on the IP would let one
    | company's drivers spend another's budget. A company can raise or lower its
    | own limit (logistics_company_settings.stop_link_rate_limit).
    |
    | The per-IP limit stays as a best-effort second layer, set much higher: it
    | is there to blunt someone walking the token space from one address, not to
    | police a driver filling in one form. Its key is trustworthy only when
    | TRUSTED_PROXIES matches the platform proxy configuration.
    |
    */

    'stop_link' => [
        'per_token_per_minute' => (int) env('LOGISTICS_STOP_LINK_TOKEN_RATE', 12),
        'per_ip_per_minute'    => (int) env('LOGISTICS_STOP_LINK_IP_RATE', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Customer tracking page (WP-16)
    |--------------------------------------------------------------------------
    |
    | The public tracking page is read-only, but anyone can call it, so it is
    | throttled per token and per IP like the stop link. days is how long a
    | tracking link sent to a customer keeps working.
    |
    */

    'tracking' => [
        'days'                 => (int) env('LOGISTICS_TRACKING_LINK_DAYS', 30),
        'per_token_per_minute' => (int) env('LOGISTICS_TRACKING_TOKEN_RATE', 30),
        'per_ip_per_minute'    => (int) env('LOGISTICS_TRACKING_IP_RATE', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Routing (WP-18, D18)
    |--------------------------------------------------------------------------
    |
    | The platform's OSRM server, used by companies that chose OSRM without
    | giving an address of their own. HTTPS only, on a public address. The
    | public demo server (router.project-osrm.org) forbids production use and
    | is refused outside local and testing. Empty: companies type distances.
    |
    | geoapify_key is DEKA's own Geoapify key, used by companies that chose
    | Geoapify without a key of their own (2026-12-16). Set it only in the
    | environment, never in code: the repository is public.
    |
    */

    'routing' => [
        'osrm_url'     => env('LOGISTICS_OSRM_URL', ''),
        'geoapify_key' => env('LOGISTICS_GEOAPIFY_KEY', ''),
    ],
];
