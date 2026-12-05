<?php

namespace Systems365\CustomerMessage\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Systems365\CustomerMessage\Enums\Audience;
use Systems365\Partner\Enums\AccountType;
use Systems365\Partner\Models\Partner;

/**
 * The customers a message reaches. The one rule, used for the counts on the
 * form and for sending.
 *
 * Read past the global scopes and filtered by the message's company
 * explicitly: the sending job has no user, and a scoped read would answer
 * for whoever happens to be acting.
 *
 * - One or picked: that company's contacts and shared ones, as for any
 *   document sent to a contact (Partner::recipientsForCompany()).
 * - A tag or all customers: that company's own contacts only. A shared
 *   contact is not one company's customer to message in bulk.
 */
class MessageAudience
{
    /**
     * @param  array<int, mixed>  $partnerIds
     */
    public function query(int $companyId, Audience $audience, ?int $tagId, array $partnerIds): Builder
    {
        $table = (new Partner)->getTable();

        $query = Partner::withoutGlobalScopes()
            ->whereNull($table.'.deleted_at')
            ->where($table.'.account_type', '!=', AccountType::ADDRESS->value);

        return match ($audience) {
            Audience::One, Audience::Picked => $query
                ->whereKey(array_values(array_filter(array_map('intval', $partnerIds))))
                ->where(owned_by_company($companyId)),
            // The pivot, not whereHas('tags'): that would add Tag's company
            // scope, which matches nothing in a job with no user.
            Audience::Tag => $query
                ->where($table.'.company_id', $companyId)
                ->whereIn($table.'.id', DB::table('partners_partner_tag')
                    ->where('tag_id', (int) $tagId)
                    ->select('partner_id')),
            Audience::All => $query
                ->where($table.'.company_id', $companyId)
                ->when(
                    Schema::hasColumn($table, 'customer_rank'),
                    fn (Builder $customers) => $customers->where($table.'.customer_rank', '>', 0),
                ),
        };
    }

    /**
     * The figures shown beside "To" before anything is sent.
     *
     * @param  array<int, mixed>  $partnerIds
     * @return array{customers: int, mobiles: int, emails: int, opted_out: int}
     */
    public function counts(int $companyId, Audience $audience, ?int $tagId, array $partnerIds): array
    {
        $query = $this->query($companyId, $audience, $tagId, $partnerIds);
        $table = (new Partner)->getTable();

        $ids = (clone $query)->pluck($table.'.id')->map(fn ($id): int => (int) $id)->all();

        return [
            'customers' => count($ids),
            'mobiles'   => (clone $query)->where(fn (Builder $q) => $q
                ->where($table.'.mobile', '!=', '')->orWhere($table.'.phone', '!=', ''))->count(),
            'emails'    => (clone $query)->where($table.'.email', '!=', '')->count(),
            'opted_out' => count(app(OptOuts::class)->optedOutAmong($companyId, $ids)),
        ];
    }
}
