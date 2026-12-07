<?php

namespace Systems365\Support\Services;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Models\Sequence;
use Systems365\Support\Traits\BelongsToCompany;

class SequenceService
{
    public static function next(string $code, ?int $companyId = null, array $defaults = [], ?CarbonInterface $date = null): string
    {
        $lookups = [['code' => $code, 'company_id' => $companyId]];

        if ($companyId !== null) {
            $lookups[] = ['code' => $code, 'company_id' => null];
        }

        return static::consume($lookups, ['code' => $code, 'company_id' => null], $defaults, $date);
    }

    public static function nextFor(Model $scope, string $variant = '', ?int $companyId = null, array $defaults = [], ?CarbonInterface $date = null): string
    {
        $keys = static::scopeKeys($scope, $variant, $companyId);

        return static::consume([$keys], $keys, $defaults, $date);
    }

    public static function ensure(string $code, ?int $companyId = null, array $defaults = []): Sequence
    {
        return static::resolve(['code' => $code, 'company_id' => $companyId], $defaults);
    }

    public static function ensureFor(Model $scope, string $variant = '', ?int $companyId = null, array $defaults = []): Sequence
    {
        return static::resolve(static::scopeKeys($scope, $variant, $companyId), $defaults);
    }

    public static function initialFromNames(Builder $query, string $column = 'name'): int
    {
        $highest = $query->pluck($column)
            ->map(fn ($name): int => preg_match('/(\d+)\D*$/', (string) $name, $matches) ? (int) $matches[1] : 0)
            ->max();

        return (int) $highest + 1;
    }

    protected static function scopeKeys(Model $scope, string $variant, ?int $companyId): array
    {
        return [
            'scope_type' => $scope->getMorphClass(),
            'scope_id'   => $scope->getKey(),
            'variant'    => $variant,
            'company_id' => $companyId,
        ];
    }

    protected static function consume(array $lookups, array $createKeys, array $defaults, ?CarbonInterface $date): string
    {
        return DB::transaction(function () use ($lookups, $createKeys, $defaults, $date): string {
            $sequence = null;

            foreach ($lookups as $keys) {
                if ($sequence = static::lockedQuery($keys)->first()) {
                    break;
                }
            }

            $sequence ??= static::createSequence($createKeys, $defaults);

            return $sequence->consumeNumber($date, static::highestUsedReader($defaults, $sequence));
        });
    }

    /**
     * UF-037: reads the highest number the documents themselves already use
     * under a prefix, from the same query that seeds a new sequence
     * (`initial_from`, scoped by its caller to one journal or operation
     * type).
     *
     * 2026-12-07 (modern layout, the year glued to the counter): only a name
     * that is the prefix followed by digits and nothing else counts, read as
     * a number. "Longest name first" no longer worked: under "INV-20" (the
     * year 2020) the old INV-2026-00411 is the longest name and read as 26.
     * With a padding, only names this sequence would itself write count
     * (the number padded that way), so an imported INV-2600412 neither
     * collides with nor moves a series whose numbers are INV-260412.
     *
     * A sequence found by code is read for its own company only (a shared
     * one: for the companies without their own). Its callers pass every
     * company's documents, and one company's SO-260500 must not move
     * another company's counter.
     *
     * @return (Closure(string, ?int): int)|null
     */
    protected static function highestUsedReader(array $defaults, Sequence $sequence): ?Closure
    {
        $query = $defaults['initial_from'] ?? null;

        if (! $query instanceof Builder) {
            return null;
        }

        return function (string $prefix, ?int $padding = null) use ($query, $sequence): int {
            $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix).'%';

            $digits = $padding === null
                ? '[0-9]+'
                : sprintf('([0-9]{%d}|[1-9][0-9]{%d,})', $padding, $padding);

            $names = static::forSequenceCompany(clone $query, $sequence)
                ->where('name', 'like', $like)
                // Keeps the cast below inside a bigint.
                ->whereRaw('length(name) <= ?', [mb_strlen($prefix) + 15])
                ->toBase();

            $numberFrom = mb_strlen($prefix) + 1;

            return (int) match ($query->getConnection()->getDriverName()) {
                'pgsql' => $names
                    ->whereRaw('name ~ ?', ['^'.preg_quote($prefix, '/').$digits.'$'])
                    ->selectRaw(sprintf('max(cast(substr(name, %d) as bigint)) as highest', $numberFrom))
                    ->value('highest'),
                'mysql', 'mariadb' => $names
                    ->whereRaw('name regexp ?', ['^'.preg_quote($prefix, '/').$digits.'$'])
                    ->selectRaw(sprintf('max(cast(substr(name, %d) as unsigned)) as highest', $numberFrom))
                    ->value('highest'),
                default => $names->pluck('name')
                    ->filter(fn ($name): bool => preg_match('/^'.preg_quote($prefix, '/').$digits.'$/', (string) $name) === 1)
                    ->map(fn ($name): int => (int) mb_substr((string) $name, $numberFrom - 1))
                    ->max(),
            };
        };
    }

    protected static function forSequenceCompany(Builder $query, Sequence $sequence): Builder
    {
        if ($sequence->code === null || ! in_array(BelongsToCompany::class, class_uses_recursive($query->getModel()), true)) {
            return $query;
        }

        $column = $query->getModel()->qualifyColumn('company_id');

        if ($sequence->company_id !== null) {
            return $query->where($column, $sequence->company_id);
        }

        $ownCounters = Sequence::withoutGlobalScope(CompanyScope::class)
            ->where('code', $sequence->code)
            ->whereNotNull('company_id')
            ->select('company_id');

        return $query->where(fn (Builder $documents) => $documents
            ->whereNull($column)
            ->orWhereNotIn($column, $ownCounters));
    }

    /**
     * The standard layout of a document number (owner decision, 2026-12-07:
     * "INV-260411 where the 26 is the year", every company): the letters, a
     * dash, the two-digit year, then the counter with at least four digits
     * and nothing between (INV-260001 ... INV-269999, INV-2610000). The
     * counter restarts each year. This is the one place the layout is
     * written; every numbering site passes its letters here. It is only the
     * default: a company may still change its sequences.
     *
     * @return array{prefix: string, padding: int, reset_frequency: SequenceResetFrequency}
     */
    public static function modernFormat(string $letters): array
    {
        return [
            'prefix'          => $letters.'-%(y)',
            'padding'         => 4,
            'reset_frequency' => SequenceResetFrequency::YEARLY,
        ];
    }

    protected static function resolve(array $keys, array $defaults): Sequence
    {
        return DB::transaction(function () use ($keys, $defaults): Sequence {
            return static::lockedQuery($keys)->first() ?? static::createSequence($keys, $defaults);
        });
    }

    public static function purge(array $codes = [], array $scopeModels = []): void
    {
        if (! Schema::hasTable('sequences')) {
            return;
        }

        if ($codes) {
            Sequence::withoutGlobalScope(CompanyScope::class)->whereIn('code', $codes)->delete();
        }

        foreach ($scopeModels as $scopeModel) {
            Sequence::withoutGlobalScope(CompanyScope::class)
                ->where('scope_type', (new $scopeModel)->getMorphClass())
                ->delete();
        }
    }

    public static function purgeScoped(string $scopeModel, array $scopeIds): void
    {
        if (empty($scopeIds) || ! Schema::hasTable('sequences')) {
            return;
        }

        Sequence::withoutGlobalScope(CompanyScope::class)
            ->where('scope_type', (new $scopeModel)->getMorphClass())
            ->whereIn('scope_id', $scopeIds)
            ->delete();
    }

    protected static function lockedQuery(array $keys): Builder
    {
        return Sequence::withoutGlobalScope(CompanyScope::class)
            ->where($keys)
            ->lockForUpdate();
    }

    protected static function createSequence(array $keys, array $defaults): Sequence
    {
        try {
            $sequence = DB::transaction(fn (): Sequence => Sequence::create([
                ...$keys,
                ...static::attributes($defaults),
            ]));
        } catch (UniqueConstraintViolationException) {
            return static::lockedQuery($keys)->firstOrFail();
        }

        return static::lockedQuery($keys)->whereKey($sequence->getKey())->firstOrFail();
    }

    protected static function attributes(array $defaults): array
    {
        $initial = $defaults['initial'] ?? null;

        if (is_callable($initial)) {
            $initial = (int) $initial();
        }

        $resetFrequency = $defaults['reset_frequency'] ?? SequenceResetFrequency::NEVER;

        $attributes = [
            'name'            => $defaults['name'] ?? null,
            'prefix'          => $defaults['prefix'] ?? null,
            'suffix'          => $defaults['suffix'] ?? null,
            'padding'         => $defaults['padding'] ?? 5,
            'step'            => $defaults['step'] ?? 1,
            'reset_frequency' => $resetFrequency instanceof SequenceResetFrequency ? $resetFrequency : SequenceResetFrequency::from($resetFrequency),
        ];

        // A prefix that names its period gets its start per period, from
        // the documents of that period (Sequence::atLeastUnused()). The
        // trailing digits of INV-260412 are the year and the counter
        // together: seeding from them would start the counter at 260413.
        if (
            $initial === null
            && isset($defaults['initial_from'])
            && (new Sequence($attributes))->periodPrefixFor(now()) === null
        ) {
            $initial = static::initialFromNames($defaults['initial_from']);
        }

        return [...$attributes, 'next_number' => max(1, $initial ?? 1)];
    }
}
