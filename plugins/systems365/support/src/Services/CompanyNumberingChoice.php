<?php

namespace Systems365\Support\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Support\Enums\SequenceResetFrequency;
use Systems365\Support\Models\CompanyNumbering;
use Systems365\Support\Models\Scopes\CompanyScope;
use Systems365\Support\Models\Sequence;

/**
 * Whether a company's orders, transfers, scrap and manufacturing orders
 * restart at 0001 each January or keep counting (owner, 2026-12-09: "ask the
 * client whether they want to continue or restart. Both should work, but
 * restart by default").
 *
 * Only the restart of the company's own sequences that follow the choice
 * changes, and only while they are in the standard layout (letters, dash,
 * two-digit year). A sequence the company customised (SO- with no year, a
 * suffix, another padding) is left exactly as set: making a year-less prefix
 * restart would hand out SO-00001 a second time. Next numbers are kept, so
 * the series continues either way: SO-260412, then SO-270413 when counting
 * on, or SO-270001 when restarting.
 */
class CompanyNumberingChoice
{
    /**
     * @throws AuthorizationException
     */
    public function choose(int $companyId, bool $restartYearly): int
    {
        // Repeated here and not only on the screen: the action can be
        // called with any company id, and Gate::before must not let a
        // policy check carrying arguments through (SecurityServiceProvider).
        if (! Gate::allows('chooseRestartIn', [Sequence::class, $companyId])) {
            throw new AuthorizationException(__('support::filament/resources/sequence/pages/manage-sequences.header-actions.restart.refused'));
        }

        $frequency = $restartYearly ? SequenceResetFrequency::YEARLY : SequenceResetFrequency::NEVER;

        return DB::transaction(function () use ($companyId, $restartYearly, $frequency): int {
            $numbering = CompanyNumbering::forCompany($companyId);
            $numbering->orders_restart_yearly = $restartYearly;
            $numbering->save();

            $changed = 0;

            // Through the model, one row at a time: the read-only guard is
            // asked, and changing the restart clears the period key so the
            // kept next number carries on.
            Sequence::withoutGlobalScope(CompanyScope::class)
                ->where('company_id', $companyId)
                ->where('follows_company_restart', true)
                ->whereNull('suffix')
                ->where('prefix', 'like', '%-\%(y)')
                ->where('reset_frequency', '!=', $frequency->value)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->each(function (Sequence $sequence) use ($frequency, &$changed): void {
                    $sequence->update(['reset_frequency' => $frequency]);

                    $changed++;
                });

            return $changed;
        });
    }
}
