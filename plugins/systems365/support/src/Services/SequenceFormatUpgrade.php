<?php

namespace Systems365\Support\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Models\CompanyNumbering;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Models\Sequence;

/**
 * Moves existing sequences to the standard number layout (owner decision,
 * 2026-12-07: "INV-260411 where the 26 is the year", every company at the
 * next release). Changing the defaults in the code reaches only sequences
 * made afterwards; every company already has its rows.
 *
 * Only the layout changes (prefix, padding, yearly restart). The next number
 * and the per-period counters are left as they are, so the series continues:
 * INV-2026-00411, then INV-260412. Numbers already on documents are not
 * touched.
 *
 * A sequence a company has customised is left alone. Customised means it no
 * longer has the layout the software itself wrote: it has a suffix, a
 * padding other than 5, a step other than 1, or a prefix and restart other
 * than the two the software used -
 *   - letters, a dash or slash, %(year), the same dash or slash, restarting
 *     yearly (INV-%(year)-, EXP/%(year)/), or
 *   - no year and never restarting, exactly as written for that sequence
 *     (SO-, PO-, MO-, SP-, and WH/IN/ on an operation type).
 * Changed letters alone are kept and get the new layout (FACT-%(year)-
 * becomes FACT-%(y)).
 */
class SequenceFormatUpgrade
{
    /**
     * The prefixes the software wrote for the sequences that had no year.
     * Named here, although they belong to other plugins, because this is a
     * one-time repair of rows in the support table; the layout itself is
     * SequenceService::modernFormat() only.
     *
     * Both separators: the software wrote SO/ until commit dcc6b2d9dc and
     * SO- after it, and installations made before kept SO/. Production's
     * shared order counters were SO/ and PO/, so v1.20.0 left every
     * company's orders in the old layout (found 2026-12-10, read-only check).
     */
    protected const YEARLESS_DEFAULTS = [
        'sales.order'         => ['SO-', 'SO/'],
        'purchases.order'     => ['PO-', 'PO/'],
        'manufacturing.order' => ['MO-', 'MO/'],
        'inventories.scrap'   => ['SP-', 'SP/'],
    ];

    /**
     * @return array{converted: int, skipped_companies: list<int>}
     */
    public function run(): array
    {
        $converted = 0;
        $skipped = [];

        $companyIds = Sequence::withoutGlobalScope(CompanyScope::class)
            ->distinct()
            ->orderBy('company_id')
            ->pluck('company_id');

        foreach ($companyIds as $companyId) {
            // migrate runs with no user, and a read-only company (trial
            // ended, invoice overdue) refuses every such write (platform
            // billing guard, protected). One transaction per company; a
            // refusal skips that company and is logged, never forced. The
            // v1.18.36 deploy failed on exactly that.
            try {
                $converted += DB::transaction(fn (): int => $this->convertCompany($companyId));
            } catch (ValidationException) {
                $skipped[] = (int) $companyId;

                $this->markPending((int) $companyId);

                Log::warning('Number layout upgrade skipped a company that refused the write.', [
                    'company_id' => $companyId,
                ]);
            }
        }

        return ['converted' => $converted, 'skipped_companies' => $skipped];
    }

    /**
     * The companies run() skipped while read-only, converted once they can
     * be written to again (owner, 2026-12-09). Run hourly by
     * `sequences:finish-layout-upgrade`. Only recorded companies: running
     * the upgrade again everywhere would also re-convert a sequence a
     * company deliberately put back to its old layout after the release.
     *
     * @return array{converted: int, finished_companies: list<int>, still_read_only: list<int>}
     */
    public function finishPending(): array
    {
        $converted = 0;
        $finished = [];
        $stillReadOnly = [];

        if (! Schema::hasTable('support_company_numbering')) {
            return ['converted' => 0, 'finished_companies' => [], 'still_read_only' => []];
        }

        $companyIds = DB::table('support_company_numbering')
            ->where('layout_upgrade_pending', true)
            ->orderBy('company_id')
            ->pluck('company_id');

        foreach ($companyIds as $companyId) {
            try {
                $converted += DB::transaction(function () use ($companyId): int {
                    $count = $this->convertCompany((int) $companyId);

                    $this->clearPending((int) $companyId);

                    return $count;
                });

                $finished[] = (int) $companyId;
            } catch (ValidationException) {
                // Still read-only: left pending for the next run, never forced.
                $stillReadOnly[] = (int) $companyId;
            }
        }

        return ['converted' => $converted, 'finished_companies' => $finished, 'still_read_only' => $stillReadOnly];
    }

    /**
     * A query write, not a model save: the company is read-only, and the
     * guard would refuse the record of the very skip it caused. This is the
     * upgrade's own bookkeeping, not the company's data.
     */
    protected function markPending(int $companyId): void
    {
        if (! Schema::hasTable('support_company_numbering')) {
            return;
        }

        DB::table('support_company_numbering')->upsert(
            [['company_id' => $companyId, 'layout_upgrade_pending' => true, 'created_at' => now(), 'updated_at' => now()]],
            ['company_id'],
            ['layout_upgrade_pending', 'updated_at'],
        );
    }

    protected function clearPending(int $companyId): void
    {
        DB::table('support_company_numbering')
            ->where('company_id', $companyId)
            ->update(['layout_upgrade_pending' => false, 'updated_at' => now()]);
    }

    /**
     * Safe to run again (for a company skipped while read-only): a converted
     * sequence no longer has the old layout, so nothing matches twice.
     */
    public function convertCompany(?int $companyId): int
    {
        $converted = 0;

        Sequence::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->each(function (Sequence $sequence) use (&$converted): void {
                $format = $this->formatFor($sequence);

                if ($format === null) {
                    return;
                }

                // Orders and transfers restart as the company chose (owner,
                // 2026-12-09; yearly unless it chose to keep counting).
                if ($sequence->follows_company_restart) {
                    $format['reset_frequency'] = CompanyNumbering::restartFor($sequence->company_id === null ? null : (int) $sequence->company_id);
                }

                // Through the model on purpose: the read-only guard must be
                // asked, and changing the restart clears the period key so
                // the kept next number carries into the current year.
                $sequence->update($format);

                $converted++;
            });

        return $converted;
    }

    /**
     * The standard layout for a sequence still in the software's old one,
     * or null for a customised sequence.
     *
     * @return array{prefix: string, padding: int, reset_frequency: SequenceResetFrequency}|null
     */
    public function formatFor(Sequence $sequence): ?array
    {
        $prefix = (string) $sequence->prefix;

        if (filled($sequence->suffix) || $sequence->padding !== 5 || $sequence->step !== 1 || $prefix === '') {
            return null;
        }

        if ($sequence->reset_frequency === SequenceResetFrequency::YEARLY) {
            return preg_match('~^([^%]+)([/-])%\(year\)\2$~', $prefix, $matches)
                ? $this->modern($matches[1])
                : null;
        }

        if ($sequence->reset_frequency !== SequenceResetFrequency::NEVER || str_contains($prefix, '%')) {
            return null;
        }

        if ($sequence->code !== null) {
            return in_array($prefix, self::YEARLESS_DEFAULTS[$sequence->code] ?? [], true)
                ? $this->modern($prefix)
                : null;
        }

        // An operation type's WH/IN/ (or IN/ without a warehouse). A
        // journal's sequence always had the year.
        return $sequence->scope_type !== null && preg_match('~^([^/]+(?:/[^/]+)*)/$~', $prefix, $matches)
            ? $this->modern($matches[1])
            : null;
    }

    /**
     * @return array{prefix: string, padding: int, reset_frequency: SequenceResetFrequency}
     */
    protected function modern(string $letters): array
    {
        return SequenceService::modernFormat(str_replace('/', '-', rtrim($letters, '/-')));
    }
}
