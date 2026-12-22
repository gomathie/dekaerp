<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\AccountType;
use Systems365\Account\Enums\DisplayType;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Facades\Account as AccountFacade;
use Systems365\Account\Models\Account;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Account\Services\InvoiceWriteOff;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Models\Warehouse;
use Systems365\Product\Models\Product;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Models\BagCheck;
use Systems365\WaterFactory\Models\CompanySetting;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\FactoryDay;
use Systems365\WaterFactory\Models\GateHandover;
use Systems365\WaterFactory\Models\Shift;

/**
 * The manager's decision on a difference (plan 13 §6.7, GF-9, D-GF-12).
 *
 * The only writer of a difference's decision. Each difference is decided
 * once (row locked, state must be open) and posts once:
 *
 * - Money short: written off to the company's write-off account, or charged
 *   to a person's receivable; either way out of the journal the handover
 *   booked the recorded amount into. The customer's invoice is never touched.
 * - Bags or water: the stock is counted to what was found through the
 *   ordinary count (`ProductQuantity::applyCount()`), so valuation and lot
 *   rules apply. Charging a shortage also books its cost to the person's
 *   receivable against the write-off account. An over can only be written
 *   off: nobody is charged for having more.
 *
 * A wrong decision is undone with `undo()` (2026-12-22): the mirror entry and
 * the opposite count, then the difference is open again to be decided anew.
 */
class DifferenceDecisions
{
    public const PERMISSION = 'decide_water_factory_difference';

    public const WRITE_OFF = 'write_off';

    public const CHARGE = 'charge';

    public function decide(Difference $difference, string $decision, string $reason, ?int $chargedUserId = null): Difference
    {
        $companyId = (int) $difference->company_id;

        GateSales::guard($companyId, self::PERMISSION, $this->partFor($difference->kind));

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('water-factory::exceptions.decision-reason')]);
        }

        if (! in_array($decision, [self::WRITE_OFF, self::CHARGE], true)) {
            throw ValidationException::withMessages(['decision' => __('water-factory::exceptions.decision-unknown')]);
        }

        // Charging someone for having more than expected makes no sense.
        if ($decision === self::CHARGE && in_array($difference->kind, [DifferenceKind::BAGS_OVER, DifferenceKind::WATER_OVER], true)) {
            throw ValidationException::withMessages(['decision' => __('water-factory::exceptions.charge-over')]);
        }

        $person = $decision === self::CHARGE ? $this->person($companyId, $chargedUserId) : null;

        return DB::transaction(function () use ($difference, $decision, $reason, $person, $companyId): Difference {
            $locked = Difference::withoutGlobalScopes()
                ->whereKey($difference->id)
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->firstOrFail();

            // Decided once (D-GF-12): a double click or a second manager finds it done.
            if ($locked->state !== DifferenceState::OPEN) {
                throw ValidationException::withMessages(['decision' => __('water-factory::exceptions.difference-decided')]);
            }

            $moveId = $locked->kind === DifferenceKind::MONEY_SHORT
                ? $this->postMoney($locked, $person)
                : $this->adjustStock($locked, $person);

            $locked->forceFill([
                'state'           => $decision === self::CHARGE ? DifferenceState::CHARGED : DifferenceState::WRITTEN_OFF,
                'decided_by_id'   => Auth::guard('web')->id(),
                'decided_at'      => now(),
                'decision_reason' => $reason,
                'charged_user_id' => $person?->id,
                'account_move_id' => $moveId,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Undo a decision (2026-12-22, owner: "build undoing a difference
     * decision"). Same right as deciding, a reason, row locked, only a
     * decided difference. Nothing is edited or deleted: the decision's
     * entry gets its mirror entry, the stock count is reversed through the
     * ordinary count, and the difference is open again. An undo that would
     * take stock below what is there is refused, never partly applied,
     * because the goods have left since and the books would no longer match.
     */
    public function undo(Difference $difference, string $reason): Difference
    {
        $companyId = (int) $difference->company_id;

        GateSales::guard($companyId, self::PERMISSION, $this->partFor($difference->kind));

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('water-factory::exceptions.undo-reason')]);
        }

        return DB::transaction(function () use ($difference, $reason, $companyId): Difference {
            $locked = Difference::withoutGlobalScopes()
                ->whereKey($difference->id)
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->firstOrFail();

            // Only a decision can be undone; a double click finds it open again.
            if (! in_array($locked->state, [DifferenceState::WRITTEN_OFF, DifferenceState::CHARGED], true)) {
                throw ValidationException::withMessages(['decision' => __('water-factory::exceptions.difference-not-decided')]);
            }

            if ($locked->kind !== DifferenceKind::MONEY_SHORT) {
                [$productId, $locationId] = $this->stockPlace($locked);
                $short = in_array($locked->kind, [DifferenceKind::BAGS_SHORT, DifferenceKind::WATER_SHORT], true);
                $quantity = (float) $locked->quantity;

                if (! $short) {
                    $onHand = (float) ProductQuantity::withoutGlobalScopes()
                        ->where('product_id', $productId)->where('location_id', $locationId)->sum('quantity');

                    if ($onHand + 0.00005 < $quantity) {
                        throw ValidationException::withMessages(['stock' => __('water-factory::exceptions.undo-no-stock')]);
                    }
                }

                $this->count($productId, $locationId, $short ? $quantity : -$quantity);
            }

            $undoMoveId = $locked->account_move_id ? $this->mirror($locked, (int) $locked->account_move_id) : null;

            $locked->forceFill([
                'state'           => DifferenceState::OPEN,
                'decided_by_id'   => null,
                'decided_at'      => null,
                'decision_reason' => null,
                'charged_user_id' => null,
                'account_move_id' => null,
                'undone_by_id'    => Auth::guard('web')->id(),
                'undone_at'       => now(),
                'undo_reason'     => $reason,
                'undo_move_id'    => $undoMoveId,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Edit a mistaken decision (2026-12-22, owner: "a mistaken entry should
     * be able to be edited as well apart from undo"): undo and decide again
     * in one transaction, so the difference is never left open between the
     * two and a refused new decision leaves the old one standing. The books
     * keep the original entry, its mirror and the new entry; nothing posted
     * is edited in place.
     */
    public function change(Difference $difference, string $decision, string $reason, ?int $chargedUserId = null): Difference
    {
        return DB::transaction(function () use ($difference, $decision, $reason, $chargedUserId): Difference {
            $open = $this->undo($difference, $reason);

            return $this->decide($open, $decision, $reason, $chargedUserId);
        });
    }

    /** Post the decision's entry again with debit and credit swapped, dated today. */
    protected function mirror(Difference $difference, int $moveId): int
    {
        $companyId = (int) $difference->company_id;
        $original = Move::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($moveId)->firstOrFail();
        $lines = MoveLine::withoutGlobalScopes()->where('move_id', $original->id)->where('display_type', DisplayType::PRODUCT)->get();
        $label = __('water-factory::exceptions.undo-memo', ['kind' => $difference->kind->getLabel()]);

        $move = Move::query()->create([
            'move_type'   => MoveType::ENTRY,
            'state'       => MoveState::DRAFT,
            'company_id'  => $companyId,
            'journal_id'  => $original->journal_id,
            'currency_id' => $original->currency_id,
            'partner_id'  => $original->partner_id,
            'date'        => now()->toDateString(),
            'reference'   => $label,
        ]);

        foreach ($lines as $line) {
            $this->line($move, (int) $line->account_id, (float) $line->credit, (float) $line->debit, $label, $line->partner_id ? (int) $line->partner_id : null);
        }

        return (int) AccountFacade::confirmMove(AccountFacade::computeAccountMove($move->refresh()))->id;
    }

    protected function partFor(DifferenceKind $kind): string
    {
        return match ($kind) {
            DifferenceKind::MONEY_SHORT                             => GateCollections::PART,
            DifferenceKind::WATER_SHORT, DifferenceKind::WATER_OVER => FactoryDays::PART,
            DifferenceKind::BAGS_SHORT, DifferenceKind::BAGS_OVER   => 'material_check',
        };
    }

    /** Only an active member of that company is charged (not another tenant's user). */
    protected function person(int $companyId, ?int $userId): User
    {
        $person = $userId
            ? User::query()
                ->whereKey($userId)
                ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
                ->first()
            : null;

        if (! $person) {
            throw ValidationException::withMessages(['charged_user_id' => __('water-factory::exceptions.charge-person')]);
        }

        return $person;
    }

    protected function postMoney(Difference $difference, ?User $person): int
    {
        $handover = GateHandover::withoutGlobalScopes()
            ->where('company_id', $difference->company_id)
            ->whereKey($difference->source_id)
            ->firstOrFail();

        $journal = Journal::withoutGlobalScopes()
            ->where('company_id', $difference->company_id)
            ->whereKey($handover->journal_id)
            ->first();

        if (! $journal?->default_account_id) {
            throw ValidationException::withMessages(['journal' => __('water-factory::exceptions.decision-journal')]);
        }

        // The handover booked what was recorded; the gap leaves that journal.
        return $this->post(
            $difference,
            $person ? $this->receivableFor($person, (int) $difference->company_id) : $this->writeOffAccount((int) $difference->company_id),
            (int) $journal->default_account_id,
            (float) $difference->amount,
            $person,
            $journal->currency_id,
        );
    }

    protected function adjustStock(Difference $difference, ?User $person): ?int
    {
        [$productId, $locationId] = $this->stockPlace($difference);
        $quantity = (float) $difference->quantity;
        $short = in_array($difference->kind, [DifferenceKind::BAGS_SHORT, DifferenceKind::WATER_SHORT], true);

        $this->count($productId, $locationId, $short ? -$quantity : $quantity);

        if (! $person) {
            return null;
        }

        $cost = round($quantity * (float) Product::withoutGlobalScopes()->whereKey($productId)->value('cost'), 2);

        // A product with no cost has nothing to recover; the count stands.
        if ($cost < 0.005) {
            return null;
        }

        $companyId = (int) $difference->company_id;

        return $this->post($difference, $this->receivableFor($person, $companyId), $this->writeOffAccount($companyId), $cost, $person, null);
    }

    /** @return array{0: int, 1: int} */
    protected function stockPlace(Difference $difference): array
    {
        $companyId = (int) $difference->company_id;

        if (in_array($difference->kind, [DifferenceKind::WATER_SHORT, DifferenceKind::WATER_OVER], true)) {
            $day = FactoryDay::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($difference->source_id)->firstOrFail();
            $location = Warehouse::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->value('lot_stock_location_id');

            return [(int) $day->product_id, (int) $location];
        }

        $check = BagCheck::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($difference->source_id)->firstOrFail();
        $setting = CompanySetting::forCompany($companyId);
        // Read past the scopes by key: the decider may not see the shift.
        $shift = Shift::withoutGlobalScopes()->where('company_id', $companyId)->whereKey($check->shift_id)->firstOrFail();
        $packing = app(MaterialCheck::class)->packingProduct($shift);

        if (! $packing || ! $setting->production_floor_location_id) {
            throw ValidationException::withMessages(['floor' => __('water-factory::exceptions.floor-missing')]);
        }

        return [(int) $packing, (int) $setting->production_floor_location_id];
    }

    /**
     * Count the place to what was found, through the ordinary count, newest
     * lot first (D-GF-13). A shortage never takes a quant below zero here.
     */
    protected function count(int $productId, int $locationId, float $change): void
    {
        $quants = ProductQuantity::withoutGlobalScopes()
            ->where('product_id', $productId)
            ->where('location_id', $locationId)
            ->orderByDesc('lot_id')
            ->orderByDesc('id')
            ->get();

        if ($quants->isEmpty()) {
            throw ValidationException::withMessages(['stock' => __('water-factory::exceptions.decision-no-stock')]);
        }

        if ($change > 0) {
            $quant = $quants->first();
            $quant->forceFill(['counted_quantity' => (float) $quant->quantity + $change, 'inventory_quantity_set' => true])->save();
            $quant->applyCount();

            return;
        }

        $left = -$change;

        foreach ($quants as $quant) {
            if ($left < 0.00005) {
                break;
            }

            $take = min($left, max(0.0, (float) $quant->quantity));

            if ($take <= 0) {
                continue;
            }

            $quant->forceFill(['counted_quantity' => (float) $quant->quantity - $take, 'inventory_quantity_set' => true])->save();
            $quant->applyCount();
            $left -= $take;
        }
    }

    protected function post(Difference $difference, int $debitAccountId, int $creditAccountId, float $amount, ?User $person, ?int $currencyId): int
    {
        $companyId = (int) $difference->company_id;
        $journal = Journal::withoutGlobalScopes()->where('company_id', $companyId)->where('type', JournalType::GENERAL)->orderBy('id')->first();

        if (! $journal) {
            throw ValidationException::withMessages(['journal' => __('water-factory::exceptions.decision-journal')]);
        }

        $label = __('water-factory::exceptions.decision-memo', ['kind' => $difference->kind->getLabel()]);
        $partnerId = $person?->partner_id;

        $move = Move::query()->create([
            'move_type'   => MoveType::ENTRY,
            'state'       => MoveState::DRAFT,
            'company_id'  => $companyId,
            'journal_id'  => $journal->id,
            'currency_id' => $currencyId ?: $journal->currency_id,
            'partner_id'  => $partnerId,
            'date'        => now()->toDateString(),
            'reference'   => $label,
        ]);

        $this->line($move, $debitAccountId, $amount, 0, $label, $partnerId);
        $this->line($move, $creditAccountId, 0, $amount, $label, null);

        return (int) AccountFacade::confirmMove(AccountFacade::computeAccountMove($move->refresh()))->id;
    }

    protected function line(Move $move, int $accountId, float $debit, float $credit, string $name, ?int $partnerId): void
    {
        // DisplayType set explicitly: without it MoveLine replaces the
        // account with the journal's default (AGENTS.md, Move lines by hand).
        MoveLine::query()->create([
            'move_id'      => $move->id,
            'journal_id'   => $move->journal_id,
            'company_id'   => $move->company_id,
            'currency_id'  => $move->currency_id,
            'account_id'   => $accountId,
            'partner_id'   => $partnerId,
            'name'         => $name,
            'display_type' => DisplayType::PRODUCT,
            'debit'        => $debit,
            'credit'       => $credit,
            'date'         => $move->date,
        ]);
    }

    /** The company's own write-off account (IZ-D3): none means refused, never guessed. */
    protected function writeOffAccount(int $companyId): int
    {
        $accountId = InvoiceWriteOff::accountIdFor($companyId);

        if (! $accountId) {
            throw ValidationException::withMessages(['account' => __('water-factory::exceptions.decision-write-off-account')]);
        }

        return $accountId;
    }

    /** The person's own receivable, else the company's (plan 11's driver shortage rule). */
    protected function receivableFor(User $person, int $companyId): int
    {
        // Only an account of this company: a shared contact may carry
        // another company's receivable.
        $companyAccounts = DB::table('accounts_account_companies')->where('company_id', $companyId)->select('account_id');
        $own = $person->partner_id
            ? DB::table('partners_partners')->where('id', $person->partner_id)->value('property_account_receivable_id')
            : null;

        $accountId = ($own && DB::table('accounts_account_companies')->where('company_id', $companyId)->where('account_id', $own)->exists() ? $own : null)
            ?: Account::withoutGlobalScopes()
                ->whereIn('id', $companyAccounts)
                ->where('account_type', AccountType::ASSET_RECEIVABLE)
                ->orderBy('id')
                ->value('id');

        if (! $accountId) {
            throw ValidationException::withMessages(['account' => __('water-factory::exceptions.decision-receivable')]);
        }

        return (int) $accountId;
    }
}
