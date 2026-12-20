<?php

return [

    'title' => 'Plugin',

    'table' => [
        'version'             => 'Version',
        'dependencies'        => 'Dependencies',
        'dependencies_suffix' => ' Dependencies',
    ],

    'status' => [
        'installed'     => 'Installed',
        'not_installed' => 'Not Installed',
    ],

    'filters' => [
        'installation_status' => 'Installation Status',
        'all_plugins'         => 'All Plugins',
        'installed'           => 'Installed',
        'not_installed'       => 'Not Installed',
        'active_status'       => 'Active Status',
        'author'              => 'Author',
        'webkul'              => 'Webkul',
        'third_party'         => 'Third Party',
    ],

    'actions' => [
        'install' => [
            'title'       => 'Install',
            'heading'     => 'Install Plugin :name',
            'description' => "Are you sure you want to install the ':name' plugin? This will run migrations and seeders.",
            'submit'      => 'Install Plugin',
        ],

        'companies' => [
            'title'       => 'Companies',
            'heading'     => 'Which companies may use :name?',
            'description' => 'Installing a plugin makes its code available to the whole installation. This decides which companies may actually use it — grant it to the companies whose subscription includes it. Removing a company hides the plugin from everyone in it.',
            'field'       => 'Companies',

            'notification' => [
                'title' => 'Plugin availability updated',
                'body'  => ':name is now available to :count company(ies).',
            ],
        ],
        'uninstall' => [
            'title'      => 'Uninstall',
            'heading'    => 'Uninstall Plugin',
            'submit'     => 'Uninstall Plugin',
        ],
    ],

    'notifications' => [
        'installed' => [
            'title'     => 'Plugin Installed Successfully',
            'body'      => "The ':name' plugin has been installed.",
            'switch-on' => "Next: switch ':name' on for each company that will use it, on its settings page.",
        ],
        'installing' => [
            'title' => 'Installing :name',
            'body'  => 'This takes a minute or two. You will get a notification when it is done, and can keep working meanwhile.',
        ],
        'installing-already' => [
            'title' => ':name is already being installed',
        ],
        'too-little-memory' => [
            'title' => ':name was not installed',
            'body'  => 'The server has too little free memory for an install, and starting it would interrupt everyone. Add this deploy command for one deployment, then remove it: :command',
        ],
        'installed-failed' => [
            'title' => 'Installation Failed',
        ],
        'uninstalled' => [
            'title' => 'Plugin Uninstalled Successfully',
            'body'  => "The ':name' plugin has been uninstalled.",
        ],

        'cache-rebuild-failed' => [
            'title' => 'Caches were cleared but not rebuilt',
            'body'  => 'The plugin change itself finished. The application is now running without cached config and routes, which is slower but correct. Run "php artisan optimize" and read its output to find out why it failed; the error has also been reported.',
        ],
        'uninstalled-failed' => [
            'title' => 'Uninstallation Failed',
        ],
        'uninstalled-blocked' => [
            'title' => 'Cannot Uninstall Plugin',
            'body'  => "The ':name' plugin has installed dependents that must be uninstalled first: :dependents.",
        ],
    ],

    'infolist' => [
        'section'  => [
            'plugin'       => ' Plugin Information',
            'dependencies' => 'Dependencies',
        ],
        'name'         => 'Plugin Name',
        'author'       => 'Author',
        'version'      => 'Version',
        'dependencies' => 'Required Plugins',
        'dependents'   => 'Plugins That Depend On This',
        'is_installed' => 'Installation Status',
        'license'      => 'License',
        'summary'      => 'Description',

        'dependencies-repeater' => [
            'title'        => 'Required Plugins',
            'name'         => 'Plugin Name',
            'is_installed' => 'Installed',
            'placeholder'  => 'No dependencies required',
        ],

        'dependents-repeater' => [
            'title'        => 'Plugins That Depend On This',
            'name'         => 'Plugin Name',
            'is_installed' => 'Installed',
            'placeholder'  => 'No dependents',
        ],

    ],

    'names' => [
        'accounting'     => 'Accounting',
        'accounts'       => 'Accounts',
        'analytics'      => 'Analytics',
        'barcode'        => 'Barcode',
        'blogs'          => 'Blogs',
        'chatter'        => 'Chatter',
        'contacts'       => 'Contacts',
        'employees'      => 'Employees',
        'fields'         => 'Custom Fields',
        'full-calendar'  => 'Calendar',
        'inventories'    => 'Inventory',
        'invoices'       => 'Invoices',
        'maintenance'    => 'Maintenance',
        'manufacturing'  => 'Manufacturing',
        'partners'       => 'Partners',
        'payments'       => 'Payments',
        'plugin-manager' => 'Plugin Manager',
        'products'       => 'Products',
        'projects'       => 'Projects',
        'purchases'      => 'Purchases',
        'recruitments'   => 'Recruitment',
        'sales'          => 'Sales',
        'security'       => 'Security',
        'support'        => 'Support',
        'table-views'    => 'Table Views',
        'time-off'       => 'Time Off',
        'timesheets'     => 'Timesheets',
        'website'        => 'Website',
    ],

    'summaries' => [
        'accounting'     => 'Manage chart of accounts, journals, and financial entries',
        'accounts'       => 'Core account management and financial settings',
        'analytics'      => 'Reports and dashboards for business insights',
        'barcode'        => 'Barcode operations app for inventory and manufacturing',
        'blogs'          => 'Manage blogs',
        'chatter'        => 'Activity log, messaging, and follow-ups on records',
        'contacts'       => 'Contact management for customers and vendors',
        'employees'      => 'Employees management',
        'fields'         => 'Add custom fields to resources',
        'full-calendar'  => 'Calendar views and event scheduling',
        'inventories'    => 'Inventory and warehouse management',
        'invoices'       => 'Invoice generation and management',
        'maintenance'    => 'Maintenance management',
        'manufacturing'  => 'Manufacturing and production management',
        'partners'       => 'Manage business partners',
        'payments'       => 'Manage payments and transactions',
        'plugin-manager' => 'Plugin Manager for DEKA Central',
        'products'       => 'Product catalog and variant management',
        'projects'       => 'Project planning and management',
        'purchases'      => 'Procurement and purchase order management',
        'recruitments'   => 'Applicant tracking and hiring',
        'sales'          => 'Sales pipeline and opportunity management',
        'security'       => 'Roles, permissions, and access control',
        'support'        => 'Customer support and ticketing',
        'table-views'    => 'Saved and customizable table views',
        'time-off'       => 'Leave management and tracking',
        'timesheets'     => 'Employee work hour tracking',
        'website'        => 'Website for customers',
    ],

];
