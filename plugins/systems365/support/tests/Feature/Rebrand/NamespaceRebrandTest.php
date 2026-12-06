<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';

/**
 * Rebrand R3 (docs/planned/02-rebrand-namespace-plan.md §4a, RB-D7). The code
 * moved from Webkul\ to Systems365\. One old class name left in code, or in a
 * column that stores class names, breaks records silently (chatter history,
 * followers, the Zoho import's known ids), so these pin all three parts: no
 * old name in code, old stored names are rewritten, and a straggler still loads.
 */
const REBRAND_MIGRATION = 'plugins/systems365/support/database/migrations/2026_12_06_000001_rename_webkul_class_names.php';

it('leaves no old namespace in the code', function () {
    $allowed = [
        base_path(REBRAND_MIGRATION),
        base_path('plugins/systems365/support/src/legacy-namespace.php'),
        __FILE__,
    ];

    $offenders = [];

    $files = Finder::create()->files()->ignoreVCS(true)
        ->name(['*.php', '*.json', '*.xml', '*.js', '*.neon', '*.yml', '*.yaml'])
        ->in(array_map(base_path(...), ['app', 'bootstrap', 'config', 'database', 'plugins', 'routes', 'tests']))
        ->exclude(['cache', 'node_modules', 'dist']);

    foreach ($files as $file) {
        if (in_array($file->getRealPath(), array_map('realpath', $allowed), true)) {
            continue;
        }

        // Webkul\NativephpRemote is the namespace of the aureuserp/nativephp-remote
        // package in vendor, not ours: renaming it broke the barcode screen.
        if (preg_match('/\bWebkul\\\\(?!NativephpRemote\\\\)|plugins[\/\\\\]+webkul\b/', $file->getContents())) {
            $offenders[] = Str::after($file->getRealPath(), base_path().DIRECTORY_SEPARATOR);
        }
    }

    expect($offenders)->toBe([]);
});

it('rewrites stored class names and puts them back on rollback', function () {
    $user = User::query()->firstOrFail();

    DB::table('notifications')->insert([
        'id'              => (string) Str::uuid(),
        'type'            => 'Webkul\\Chatter\\Notifications\\ChatterDatabaseNotification',
        'notifiable_type' => 'Webkul\\Security\\Models\\User',
        'notifiable_id'   => $user->id,
        'data'            => '{}',
        'created_at'      => now(),
        'updated_at'      => now(),
    ]);

    $migration = require base_path(REBRAND_MIGRATION);

    $migration->up();

    $row = DB::table('notifications')->where('notifiable_id', $user->id)->latest('created_at')->first();

    expect($row->notifiable_type)->toBe(User::class)
        ->and($row->type)->toBe('Systems365\\Chatter\\Notifications\\ChatterDatabaseNotification');

    $migration->up();

    expect(DB::table('notifications')->where('notifiable_type', User::class)->count())->toBeGreaterThan(0);

    $migration->down();

    expect(DB::table('notifications')->where('id', $row->id)->value('notifiable_type'))
        ->toBe('Webkul\\Security\\Models\\User');

    $migration->up();
});

it('still loads a class asked for under its old name', function () {
    $legacy = 'Webkul\\Support\\Models\\Company';

    expect(class_exists($legacy))->toBeTrue()
        ->and(new ReflectionClass($legacy))->getName()->toBe(Company::class);
});
