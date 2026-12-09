<?php

namespace Systems365\Support\Models;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Traits\BelongsToCompany;

class Sequence extends Model
{
    use BelongsToCompany;

    protected $table = 'sequences';

    protected $fillable = [
        'code',
        'scope_type',
        'scope_id',
        'variant',
        'name',
        'prefix',
        'suffix',
        'padding',
        'next_number',
        'step',
        'reset_frequency',
        'period_key',
        'company_id',
        'follows_company_restart',
    ];

    protected $casts = [
        'padding'         => 'integer',
        'next_number'     => 'integer',
        'step'            => 'integer',
        'reset_frequency' => SequenceResetFrequency::class,
        'period_numbers'  => 'array',
        // Orders and transfers: restart follows the company's choice
        // (CompanyNumbering, owner 2026-12-09).
        'follows_company_restart' => 'boolean',
    ];

    public static function autoAssignsCompany(): bool
    {
        return false;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($sequence) {
            if ($sequence->exists && $sequence->isDirty('reset_frequency')) {
                $sequence->period_key = null;
                $sequence->period_numbers = null;
            }
        });
    }

    public function scope(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'scope_type', 'scope_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * UF-037 (upstream #1796): a document dated in a period other than the
     * current one used to restart the single counter at 1, so a late
     * December invoice entered in January took INV-2026-00001 again and the
     * next January invoice took INV-2027-00001 again. Each other period now
     * keeps its own next number in `period_numbers`; only a newer period
     * becomes the current one.
     *
     * `$highestUsed`, when given, returns the highest number already used
     * under a prefix (the documents themselves; see atLeastUnused()). A number is never handed
     * out at or below it: that covers periods the counters have never seen
     * (a year before this fix) and a next number lowered by hand.
     *
     * @param  (Closure(string, ?int): int)|null  $highestUsed
     */
    public function consumeNumber(?CarbonInterface $date = null, ?Closure $highestUsed = null): string
    {
        $date ??= now();

        $step = max(1, $this->step);
        $periodKey = $this->periodKeyFor($date);

        if ($periodKey === null || $this->period_key === null || $periodKey === $this->period_key) {
            $this->period_key = $periodKey;

            $number = $this->atLeastUnused(max(1, $this->next_number), $date, $highestUsed);

            $this->next_number = $number + $step;

            $this->save();

            return $this->formatNumber($number, $date);
        }

        $counters = $this->period_numbers ?? [];
        $counters[$this->period_key] = $this->next_number;

        $number = $this->atLeastUnused(max(1, (int) ($counters[$periodKey] ?? 1)), $date, $highestUsed);

        if ($periodKey > $this->period_key) {
            // 'Y' and 'Y-m' keys compare correctly as strings.
            unset($counters[$periodKey]);
            $this->period_key = $periodKey;
            $this->next_number = $number + $step;
        } else {
            $counters[$periodKey] = $number + $step;
        }

        $this->period_numbers = $counters ?: null;

        $this->save();

        return $this->formatNumber($number, $date);
    }

    /**
     * The prefix a document of this date is numbered under, when it names
     * the period (so the documents of one period can be told apart), else
     * null: a prefix without the year cannot say which year a number was
     * used in, and those sequences keep their earlier behaviour.
     */
    public function periodPrefixFor(CarbonInterface $date): ?string
    {
        if (filled($this->suffix) || blank($this->prefix)) {
            return null;
        }

        $namesYear = str_contains($this->prefix, '%(year)') || str_contains($this->prefix, '%(y)');

        // A counter that never restarts but whose prefix names the year
        // (SO-%(y) for a company that keeps counting, owner 2026-12-09)
        // still writes the year into each number, so the numbers already used
        // under this year's prefix are known and must not be handed out
        // again. It also keeps a new such sequence from being started from
        // the digits of an existing number: those are year and counter
        // together (SO-260412 would have started it at 260413).
        $namesPeriod = match ($this->reset_frequency) {
            SequenceResetFrequency::YEARLY  => $namesYear,
            SequenceResetFrequency::MONTHLY => $namesYear && str_contains($this->prefix, '%(month)'),
            SequenceResetFrequency::NEVER   => $namesYear,
        };

        return $namesPeriod ? $this->interpolate($this->prefix, $date) : null;
    }

    /**
     * The earlier layouts of the same period, for a sequence in the modern
     * layout (`INV-%(y)`, owner decision 2026-12-07): `INV-2026-` (the
     * default until then) and `INV/2026/` (before the sequences table).
     * Numbers already issued keep their old layout, so the first modern
     * number of a year must come after them: INV-2026-00411, then
     * INV-260412, never INV-260001 again.
     *
     * @return list<string>
     */
    public function legacyPeriodPrefixesFor(CarbonInterface $date): array
    {
        if (
            $this->reset_frequency !== SequenceResetFrequency::YEARLY
            || filled($this->suffix)
            || ! preg_match('/^(.+)-%\(y\)$/', (string) $this->prefix, $matches)
            || str_contains($matches[1], '%(')
        ) {
            return [];
        }

        $year = $date->format('Y');

        return ["{$matches[1]}-{$year}-", "{$matches[1]}/{$year}/"];
    }

    /**
     * `$highestUsed($prefix, $padding)`: with a padding it counts only names
     * this sequence itself would write (the prefix, then the number padded
     * that way), with null any number after the prefix.
     */
    protected function atLeastUnused(int $number, CarbonInterface $date, ?Closure $highestUsed): int
    {
        if (! $highestUsed || ($prefix = $this->periodPrefixFor($date)) === null) {
            return $number;
        }

        $highest = $highestUsed($prefix, max(1, $this->padding));

        foreach ($this->legacyPeriodPrefixesFor($date) as $legacyPrefix) {
            $highest = max($highest, $highestUsed($legacyPrefix, null));
        }

        return max($number, $highest + 1);
    }

    /**
     * The part of a number before its counter, for a document of this date
     * ("INV-26" of INV-260412).
     */
    public function prefixFor(?CarbonInterface $date = null): string
    {
        return $this->interpolate($this->prefix, $date ?? now());
    }

    public function formatNumber(int $number, ?CarbonInterface $date = null): string
    {
        $date ??= now();

        return $this->interpolate($this->prefix, $date)
            .str_pad((string) $number, max(1, $this->padding), '0', STR_PAD_LEFT)
            .$this->interpolate($this->suffix, $date);
    }

    protected function periodKeyFor(CarbonInterface $date): ?string
    {
        return match ($this->reset_frequency) {
            SequenceResetFrequency::YEARLY  => $date->format('Y'),
            SequenceResetFrequency::MONTHLY => $date->format('Y-m'),
            default                         => null,
        };
    }

    protected function interpolate(?string $template, CarbonInterface $date): string
    {
        if (blank($template)) {
            return '';
        }

        return strtr($template, [
            '%(year)'  => $date->format('Y'),
            '%(y)'     => $date->format('y'),
            '%(month)' => $date->format('m'),
            '%(day)'   => $date->format('d'),
        ]);
    }
}
