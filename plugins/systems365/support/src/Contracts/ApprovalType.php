<?php

namespace Systems365\Support\Contracts;

use Illuminate\Validation\ValidationException;
use Systems365\Security\Models\User;

/**
 * One kind of record waiting for someone's yes or no in the mobile app
 * (`GET approvals`, 2026-12-19). The module that owns the rule implements
 * this and calls its existing approval service; support never names a module.
 *
 * Every method gets the company of the request. A record of another company,
 * or one this person may not open, does not exist here.
 */
interface ApprovalType
{
    /**
     * What this person may decide now, oldest first.
     *
     * @return list<array<string, mixed>> see item()
     */
    public function waiting(User $user, int $companyId): array;

    /**
     * One record, waiting or already decided; null when it is not this
     * company's or the person may not see it. Keys: id, title, requested_by,
     * requested_at, summary, amount and currency when it has money, state
     * (waiting, approved, refused, or the module's own word), actions.
     *
     * @return array<string, mixed>|null
     */
    public function item(User $user, int $companyId, int $id): ?array;

    /**
     * Called inside a transaction. Goes through the module's own service,
     * which repeats its checks.
     *
     * @throws ValidationException when it cannot be decided (already decided, not theirs)
     */
    public function approve(User $user, int $companyId, int $id): void;

    /**
     * @throws ValidationException
     */
    public function refuse(User $user, int $companyId, int $id, string $reason): void;
}
