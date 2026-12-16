<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Plugins a new company receives
    |--------------------------------------------------------------------------
    |
    | Entitlement is an installation-level decision: a company created from now
    | on should start with the modules it is meant to have, not with whatever
    | happens to be installed. List plugin names (the `plugins.name` column,
    | e.g. "products", "accounts") to define that set.
    |
    | `null` means "every installed plugin", which is the behaviour that existed
    | before this setting and is kept as the default so installing a plugin does
    | not silently stop reaching new companies. Setting an explicit list never
    | revokes anything from a company that already has it - see
    | PluginEntitlementService::grantDefaults().
    |
    */

    'default_company_plugins' => null,

    /*
    |--------------------------------------------------------------------------
    | Plugins each company must still switch on after install
    |--------------------------------------------------------------------------
    |
    | These plugins keep their own per-company switch, off by default, on
    | their settings page. U8 (2026-12-01): "installed" alone left people
    | looking for a module that was not yet on anywhere, so the install
    | notice names this next step for them (PluginInstallRunner::installedMessage).
    |
    | Customer messages left this list on 2026-12-07 (user: merged into
    | Contacts, every company): it is no longer a module and has no switch.
    |
    */

    'switched_on_per_company' => [
        'assistant',
        'attendances',
        'fleet',
        'logistics',
        // Plan 13 WF-1: the grant is not the factory switch. A company turns
        // the workspace on from its own settings, like Fleet and Logistics.
        'water-factory',
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins that are never an entitlement
    |--------------------------------------------------------------------------
    |
    | Core plugins (`->isCore()` in their service provider) are part of the
    | installation, not a module a company buys: the base UI, the permission
    | layer, the plugin manager itself, contacts, table views, custom fields,
    | analytics, calendars and chatter. They are listed explicitly rather than
    | derived at runtime so the boundary is readable and testable - a new core
    | plugin must be added here deliberately, and forgetting it fails closed
    | (its routes get guarded) rather than open.
    |
    */

    'entitlements' => [
        'exempt' => [
            'analytics',
            'chatter',
            // Not `->isCore()` (it installs like a module), but Sales, Purchases,
            // Invoicing and the rest all read contacts, so turning it off for one
            // company would break them. User decision, 2026-11-05.
            'contacts',
            // Customer messages are part of Contacts for every company (user
            // decision, 2026-12-07): a core plugin, never granted or revoked.
            'customer-messages',
            'fields',
            'full-calendar',
            'partners',
            'plugin-manager',
            'security',
            'support',
            'table-views',
        ],

        /*
         * A super admin administers the installation, not a tenant, and may
         * have no company membership at all - the recovery path. Entitlement is
         * still enforced for everyone else.
         */
        'super_admin_bypass' => true,
    ],
];
