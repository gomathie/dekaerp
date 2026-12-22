<?php

namespace Systems365\Manufacturing\Support;

use Closure;
use Systems365\Support\Models\Company;

/**
 * What a company makes (plan 13 GF-13, D-GF-17).
 *
 * Manufacturing asks the question; the module that owns a type registers it
 * here, so Manufacturing never names that module. A type says whether the
 * company may choose it (its plan holds the module), whether it is the
 * company's type now (read from the module's own switch, so there is no
 * second record to drift), and what choosing it does. "Something else" is
 * built in and does nothing: choosing another type never switches a module
 * off, because that would hide a factory's records by a click on a radio.
 *
 * The registry is static and packageBooted() can run more than once, so a
 * key registered twice keeps its first entry.
 */
class BusinessTypes
{
    public const OTHER = 'other';

    /**
     * @var array<string, array{label: Closure, available: Closure, current: Closure, choose: Closure}>
     */
    protected static array $types = [];

    /**
     * @param  Closure(): string  $label
     * @param  Closure(int): bool  $available
     * @param  Closure(int): bool  $current
     * @param  Closure(Company): void  $choose
     */
    public static function register(string $key, Closure $label, Closure $available, Closure $current, Closure $choose): void
    {
        if ($key === self::OTHER || isset(static::$types[$key])) {
            return;
        }

        static::$types[$key] = compact('label', 'available', 'current', 'choose');
    }

    /**
     * @return array<string, string> key => label, "Something else" last
     */
    public static function options(): array
    {
        return collect(static::$types)
            ->map(fn (array $type): string => ($type['label'])())
            ->put(self::OTHER, __('manufacturing::filament/clusters/settings/pages/manage-business-type.types.other'))
            ->all();
    }

    public static function has(string $key): bool
    {
        return $key === self::OTHER || isset(static::$types[$key]);
    }

    public static function isAvailable(string $key, int $companyId): bool
    {
        if ($key === self::OTHER) {
            return true;
        }

        return isset(static::$types[$key]) && (bool) (static::$types[$key]['available'])($companyId);
    }

    public static function currentFor(int $companyId): string
    {
        foreach (static::$types as $key => $type) {
            if (($type['current'])($companyId)) {
                return $key;
            }
        }

        return self::OTHER;
    }

    /**
     * Runs the type's own setup. The caller has already checked who may
     * choose; the type repeats its module's own checks.
     */
    public static function apply(string $key, Company $company): void
    {
        if ($key === self::OTHER || ! isset(static::$types[$key])) {
            return;
        }

        (static::$types[$key]['choose'])($company);
    }
}
