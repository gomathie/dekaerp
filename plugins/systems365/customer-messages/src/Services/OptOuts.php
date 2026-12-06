<?php

namespace Systems365\CustomerMessage\Services;

use Illuminate\Support\Facades\DB;
use Systems365\CustomerMessage\Models\OptOut;
use Systems365\Security\Models\User;

/**
 * Customers who said no to messages, per company. The one reader and writer.
 *
 * Why (user, 2026-12-05; Ghana Act 843 s.40, Zambia DPA 2021): a customer
 * may refuse direct marketing. SMS from a sender ID cannot receive "STOP",
 * so the "no" comes from the email link or from staff on the contact page.
 */
class OptOuts
{
    public const SOURCE_STAFF = 'staff';

    public const SOURCE_LINK = 'link';

    public function isOptedOut(int $companyId, int $partnerId): bool
    {
        return OptOut::query()
            ->where('company_id', $companyId)
            ->where('partner_id', $partnerId)
            ->exists();
    }

    /**
     * @param  array<int, int>  $partnerIds
     * @return array<int, int>
     */
    public function optedOutAmong(int $companyId, array $partnerIds): array
    {
        if ($partnerIds === []) {
            return [];
        }

        return OptOut::query()
            ->where('company_id', $companyId)
            ->whereIn('partner_id', $partnerIds)
            ->pluck('partner_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function optOut(int $companyId, int $partnerId, string $source, ?User $by = null): void
    {
        // insertOrIgnore: a second click or a second link visit keeps the
        // first record rather than failing on the unique key.
        DB::table('customer_messages_opt_outs')->insertOrIgnore([
            'company_id'     => $companyId,
            'partner_id'     => $partnerId,
            'source'         => $source,
            'recorded_by_id' => $by?->getKey(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function optIn(int $companyId, int $partnerId): void
    {
        OptOut::query()
            ->where('company_id', $companyId)
            ->where('partner_id', $partnerId)
            ->delete();
    }
}
