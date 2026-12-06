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
    ];

    protected $casts = [
        'padding'         => 'integer',
        'next_number'     => 'integer',
        'step'            => 'integer',
        'reset_frequency' => SequenceResetFrequency::class,
        'period_numbers'  => 'array',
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
     * under a prefix (the documents themselves). A number is never handed
     * out at or below it: that covers periods the counters have never seen
     * (a year before this fix) and a next number lowered by hand.
     *
     * @param  (Closure(string): int)|null  $highestUsed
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

        $namesPeriod = match ($this->reset_frequency) {
            SequenceResetFrequency::YEARLY  => str_contains($this->prefix, '%(year)') || str_contains($this->prefix, '%(y)'),
            SequenceResetFrequency::MONTHLY => (str_contains($this->prefix, '%(year)') || str_contains($this->prefix, '%(y)')) && str_contains($this->prefix, '%(month)'),
            default                         => false,
        };

        return $namesPeriod ? $this->interpolate($this->prefix, $date) : null;
    }

    protected function atLeastUnused(int $number, CarbonInterface $date, ?Closure $highestUsed): int
    {
        if (! $highestUsed || ($prefix = $this->periodPrefixFor($date)) === null) {
            return $number;
        }

        return max($number, $highestUsed($prefix) + 1);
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
