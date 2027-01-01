<?php

namespace Systems365\Account\Support;

use Illuminate\Support\Collection;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Models\Move;

/**
 * Other bills of the same vendor, in the same company, that carry the same
 * bill reference (the vendor's own invoice number), ignoring case.
 *
 * UF-047 (upstream #1893; owner 2026-12-29: "warn and still allow", like
 * negative stock): a vendor invoice received twice (email and paper, or two
 * clerks) was entered, posted and paid twice with nothing pointing it out.
 * This only finds them; Confirm warns and still posts. Never turn it into a
 * refusal without asking the owner: vendors do reuse references.
 */
class DuplicateBillReference
{
    /**
     * @return Collection<int, Move>
     */
    public static function others(Move $bill): Collection
    {
        $reference = trim((string) $bill->reference);

        if ($reference === '' || ! $bill->isPurchaseDocument() || ! $bill->partner_id || ! $bill->company_id) {
            return collect();
        }

        // Past the scopes, filtered by the bill's own company explicitly: the
        // clerk may see only their own records (OwnershipScope), and a
        // duplicate entered by a colleague is exactly the one to find.
        return Move::withoutGlobalScopes()
            ->where('company_id', $bill->company_id)
            ->where('move_type', $bill->move_type)
            ->whereIn('partner_id', array_filter([$bill->partner_id, $bill->commercial_partner_id]))
            ->whereRaw('LOWER(TRIM(reference)) = ?', [mb_strtolower($reference)])
            ->where('state', '!=', MoveState::CANCEL)
            ->when($bill->exists, fn ($query) => $query->whereKeyNot($bill->getKey()))
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'name', 'reference']);
    }

    public static function warning(Move $bill): ?string
    {
        $others = static::others($bill);

        if ($others->isEmpty()) {
            return null;
        }

        return __('accounts::filament/resources/invoice/actions/confirm-action.duplicate-reference', [
            'reference' => trim((string) $bill->reference),
            'names'     => $others->map(fn (Move $other) => filled($other->name) && $other->name !== '/' ? $other->name : '#'.$other->id)->implode(', '),
        ]);
    }
}
