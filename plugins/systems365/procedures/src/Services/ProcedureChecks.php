<?php

namespace Systems365\Procedure\Services;

use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;

/**
 * Periodic checks (plan 12 Task 7, D-SOP-7, Guru): each published procedure
 * is confirmed still correct every `check_every_days` days by its owner or
 * an editor; 0 means never.
 *
 * The due date is one rule: the last check, else the first publication,
 * plus the interval (Procedure::nextCheckAt() for one row, dueQuery() here
 * for a list, written the same way). "Due" is a next check within
 * Procedure::CHECK_DUE_SOON_DAYS, overdue ones included; "overdue" is a next
 * check now or past.
 *
 * Lists filter company_id explicitly past the scopes: a staff member
 * working in another of their companies must not see this company's
 * procedures counted, nor this company another's. No email in v1 (D-SOP-7):
 * the lists feed Needs attention and the Overview card.
 */
class ProcedureChecks
{
    /**
     * Mark a published procedure as still correct. Repeats every guard,
     * because the super-admin Gate::before skips the policy and a Livewire
     * call can be sent without the page: the company's grant, then the
     * owner (still a reader of that company) or an editor of that company.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function markChecked(Procedure $procedure, User $actor): Procedure
    {
        return DB::transaction(function () use ($procedure, $actor): Procedure {
            // Read past the scopes by key and lock: the caller's copy may be
            // stale or from another request.
            $stored = Procedure::withoutGlobalScopes()->whereKey($procedure->getKey())->lockForUpdate()->first();

            if (! $stored) {
                throw ValidationException::withMessages([
                    'procedure' => __('procedures::procedures.writer.procedure-not-found'),
                ]);
            }

            $companyId = (int) $stored->company_id;

            ProceduresAccess::ensureEnabled($companyId);

            if (! static::mayMarkChecked($actor, $stored)) {
                throw new AuthorizationException(__('procedures::checks-and-notes.checks.not-allowed'));
            }

            // Only a published procedure has a check to confirm: a draft was
            // never read by anyone, an archived one is out of use.
            if ($stored->state !== ProcedureState::PUBLISHED) {
                throw ValidationException::withMessages([
                    'procedure' => __('procedures::checks-and-notes.checks.not-published'),
                ]);
            }

            // A model save, so the read-only guard and the company stamp run.
            // Who checked is set here only (not fillable): the read page
            // names them beside the date.
            $stored->forceFill(['checked_at' => now(), 'checked_by_id' => $actor->getKey()])->save();

            return $stored;
        });
    }

    /**
     * The owner while they may still read procedures in that company, or an
     * editor of that company. One rule for the button and the service.
     */
    public static function mayMarkChecked(?User $actor, Procedure $procedure): bool
    {
        $companyId = (int) $procedure->company_id;

        if (! $actor instanceof User) {
            return false;
        }

        if (ProceduresAccess::mayEdit($actor, $companyId)) {
            return true;
        }

        return $procedure->owner_id !== null
            && (int) $procedure->owner_id === (int) $actor->getKey()
            && ProceduresAccess::mayRead($actor, $companyId);
    }

    /**
     * Published procedures whose next check is within the due-soon window,
     * overdue ones included, soonest first.
     *
     * @return Collection<int, Procedure>
     */
    public function due(int $companyId, ?int $ownerId = null): Collection
    {
        return $this->dueQuery($companyId, now()->addDays(Procedure::CHECK_DUE_SOON_DAYS), $ownerId)->get();
    }

    /**
     * Published procedures whose next check is now or past, oldest first.
     *
     * @return Collection<int, Procedure>
     */
    public function overdue(int $companyId, ?int $ownerId = null): Collection
    {
        return $this->dueQuery($companyId, now(), $ownerId)->get();
    }

    public function overdueCount(int $companyId, ?int $ownerId = null): int
    {
        return $this->dueQuery($companyId, now(), $ownerId)->reorder()->count();
    }

    /**
     * The SQL form of Procedure::nextCheckAt(): published, an interval above
     * 0, and the last check (else the publication) plus the interval at or
     * before the given moment. A company id of 0 or less matches nothing.
     */
    protected function dueQuery(int $companyId, DateTimeInterface $until, ?int $ownerId): Builder
    {
        $nextCheck = "coalesce(procedures_procedures.checked_at, procedures_procedures.published_at) + (procedures_procedures.check_every_days * interval '1 day')";

        return Procedure::withoutGlobalScopes()
            ->where('procedures_procedures.company_id', $companyId > 0 ? $companyId : -1)
            ->where('procedures_procedures.state', ProcedureState::PUBLISHED->value)
            ->where('procedures_procedures.check_every_days', '>', 0)
            ->whereRaw('coalesce(procedures_procedures.checked_at, procedures_procedures.published_at) is not null')
            ->whereRaw("{$nextCheck} <= ?", [$until])
            ->when($ownerId !== null, fn (Builder $query) => $query->where('procedures_procedures.owner_id', $ownerId))
            ->orderByRaw($nextCheck)
            ->orderBy('procedures_procedures.id');
    }
}
