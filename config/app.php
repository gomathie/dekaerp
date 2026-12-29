<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    | The released version shown in the profile menu, linked to What's New.
    | Keep it equal to the newest released heading in CHANGELOG.md
    | (VersionMatchesChangelogTest). It was hard-coded at 1.5.0 in
    | HasFilamentDefaults while production ran 1.7.0 (2026-11-12).
    */
    'version' => env('APP_VERSION', '1.25.26'),

    /*
    | How often the frequent background jobs run, in minutes (owner,
    | 2026-12-28: "let the app sleep"). Laravel Cloud wakes the app at every
    | scheduled time it reads from schedule:list at deploy and keeps it awake
    | for the sleep timeout, so a job every minute meant the app never slept
    | and compute was billed all day. Read only by ScheduledWork::frequently().
    | A change takes effect at the next deploy.
    */
    'frequent_schedule_minutes' => (int) env('SCHEDULE_FREQUENT_MINUTES', 30),

    /*
    | Set up accounting (chart, journals, taxes, payment methods) for a company
    | as soon as it is created (user, 2026-11-19): a company without it could
    | not invoice or take payments, and the setup button was buried in
    | settings. Off in phpunit.xml so tests keep fresh, un-set-up companies.
    */
    'accounting_auto_setup' => (bool) env('ACCOUNTING_AUTO_SETUP', true),

    /*
    | Give a company a "Head office" warehouse (code HQ) when it gets the
    | Inventory module (user, 2026-12-04): without a warehouse a company has
    | no Receipts or Deliveries. Off in phpunit.xml, because a second
    | warehouse switches on multi-warehouse settings in every inventory test
    | that builds its own.
    */
    'inventory_auto_warehouse' => (bool) env('INVENTORY_AUTO_WAREHOUSE', true),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    |
    | Single source of truth for the languages available across the admin
    | panel, customer panel, user preferences, translation tooling and
    | language-switcher UI. Add a new language here and it will appear
    | everywhere automatically.
    |
    */

    'supported_locales' => [
        'en' => [
            'label'  => 'English',
            'native' => 'English',
            'flag'   => 'us',
            'rtl'    => false,
        ],
        'ar' => [
            'label'  => 'Arabic',
            'native' => 'العربية',
            'flag'   => 'sa',
            'rtl'    => true,
        ],
        'es' => [
            'label'  => 'Spanish',
            'native' => 'Español',
            'flag'   => 'es',
            'rtl'    => false,
        ],
        'fr' => [
            'label'  => 'French',
            'native' => 'Français',
            'flag'   => 'fr',
            'rtl'    => false,
        ],
        'pt_BR' => [
            'label'  => 'Portuguese (Brazil)',
            'native' => 'Português (Brasil)',
            'flag'   => 'br',
            'rtl'    => false,
        ],
        'ru' => [
            'label'  => 'Russian',
            'native' => 'Русский',
            'flag'   => 'ru',
            'rtl'    => false,
        ],
        // One Swahili, sw (D-LANG-1). The flag is Tanzania's: Swahili is
        // that country's national language, and the switcher renders
        // public/flags/{flag}.svg when that file exists.
        'sw' => [
            'label'  => 'Swahili',
            'native' => 'Kiswahili',
            'flag'   => 'tz',
            'rtl'    => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Base Currency Code
    |--------------------------------------------------------------------------
    |
    | Here you may specify the base currency code for your application.
    |
    */
    'currency' => env('APP_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store'  => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
