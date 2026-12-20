<?php

namespace Systems365\PluginManager\Services;

use Systems365\PluginManager\Package;

/**
 * Runs `{plugin}:install` as its own PHP process and reports the outcome.
 *
 * A separate process keeps the install's migrations and permission rows on
 * their own database connection, as the Plugins page always did (see
 * PluginResource's install action). Bound in the container so tests can
 * replace it: a real install regenerates every permission and takes minutes.
 */
class PluginInstallRunner
{
    public const TIMEOUT_SECONDS = 600;

    /**
     * An install runs up to three copies of the application at once (the
     * background command, the install and the permission generation), about
     * 180 MB each, measured 2026-12-20. More than their sum: the 1 GB
     * instance, about 60% free, still ran out that day.
     */
    public const MEMORY_MB = 900;

    /**
     * @return array{ok: bool, exitCode: int, output: string}
     */
    public function install(string $plugin): array
    {
        $php = escapeshellarg(Package::phpBinaryPath());
        $artisan = escapeshellarg(base_path('artisan'));
        $command = escapeshellarg("{$plugin}:install");

        $cmd = static::withTimeout(static::TIMEOUT_SECONDS, "$php $artisan $command --no-interaction 2>&1");

        $output = [];
        $exitCode = 0;

        exec($cmd, $output, $exitCode);

        return [
            'ok'       => $exitCode === 0,
            'exitCode' => $exitCode,
            'output'   => implode(PHP_EOL, array_slice($output, -10)),
        ];
    }

    /**
     * Whether this server can hold an install beside the website.
     *
     * Why: on 2026-12-20 two installs in production used up the instance's
     * memory. It restarted each time, every customer got an error page for a
     * moment, and nothing was installed. Where the limit cannot be read
     * (no container, other hosting) the install is allowed, as before.
     */
    public function hasEnoughMemory(): bool
    {
        $free = $this->freeMemoryMb();

        return $free === null || $free >= static::MEMORY_MB;
    }

    /**
     * Megabytes left under the container's memory limit, or null when there
     * is no limit to read. File cache counts as free: it is given back.
     */
    protected function freeMemoryMb(): ?int
    {
        $read = fn (string $file): string => trim((string) @file_get_contents('/sys/fs/cgroup/'.$file));

        $limit = $read('memory.max');
        $used = $read('memory.current');

        if (! ctype_digit($limit) || ! ctype_digit($used)) {
            return null;
        }

        $cache = preg_match('/^inactive_file (\d+)$/m', $read('memory.stat'), $match) ? (int) $match[1] : 0;

        return intdiv((int) $limit - (int) $used + $cache, 1024 * 1024);
    }

    /**
     * Start `plugins:install-in-background` detached from this request, so
     * the page answers at once (2026-11-12: a synchronous install outlived the
     * web request; the browser gave up and the dialog stayed open although
     * the install finished). Output goes to a per-plugin log for support.
     */
    public function startInBackground(string $plugin, ?int $userId): void
    {
        $php = escapeshellarg(Package::phpBinaryPath());
        $artisan = escapeshellarg(base_path('artisan'));
        $arguments = escapeshellarg($plugin).($userId ? ' --user='.(int) $userId : '');
        $log = escapeshellarg(storage_path('logs/plugin-install-'.preg_replace('/[^a-z0-9_-]/i', '', $plugin).'.log'));

        exec("nohup $php $artisan plugins:install-in-background $arguments > $log 2>&1 &");
    }

    /**
     * The "installed" notice, shared by the in-request and background installs.
     * A plugin with its own per-company switch also says it must be switched
     * on for each company (U8), or people look for a module that is off.
     */
    public static function installedMessage(string $plugin): string
    {
        $lang = 'plugin-manager::filament/resources/plugin.notifications.installed';
        $message = __($lang.'.body', ['name' => $plugin]);

        if (in_array($plugin, (array) config('plugin-manager.switched_on_per_company', []), true)) {
            $message .= ' '.__($lang.'.switch-on', ['name' => $plugin]);
        }

        return $message;
    }

    public static function withTimeout(int $seconds, string $command): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return $command;
        }

        if (PHP_OS_FAMILY === 'Darwin') {
            $gtimeout = trim((string) shell_exec('which gtimeout 2>/dev/null'));

            return $gtimeout !== '' ? "gtimeout {$seconds} {$command}" : $command;
        }

        return "timeout {$seconds} {$command}";
    }
}
