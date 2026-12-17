<?php

namespace Systems365\Account\Services;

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
use Systems365\Account\Models\CashHandover;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\MoveLine;
use Systems365\Fleet\Models\Driver;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Services\CompanyContext;

/**
 * Cashier counts the driver's cash (plan 11 WF-8). Counted cash moves from
 * the in-transit journal to the main cash journal. Any difference is owed
 * by the driver (D-WF-6) and never changes a customer invoice.
 */
class CashHandoverService
{
    public function handOver(Driver $driver, float $expected, float $counted, string $idempotencyKey, ?int $tripId = null): CashHandover
    {
        $companyId = (int) $driver->company_id;
        PluginEntitlement::assertForCompany('accounts', $companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('accounts::collections.errors.other-company'),
            ]);
        }

        $existing = CashHandover::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($driver, $expected, $counted, $idempotencyKey, $tripId, $companyId): CashHandover {
            $again = CashHandover::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($again) {
                return $again;
            }

            $from = app(DriverCollections::class)->cashJournalFor($driver);
            $to = Journal::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('type', JournalType::CASH)
                ->where('code', '!=', $from->code)
                ->orderBy('id')
                ->first();

            if (! $to) {
                throw ValidationException::withMessages([
                    'journal' => __('accounts::collections.errors.no-cash-journal'),
                ]);
            }

            $transfer = $this->postTransfer($driver, $from, $to, $counted);
            $difference = round($expected - $counted, 4);
            $shortage = null;

            if ($difference > 0.0001) {
                $shortage = $this->postShortage($driver, $from, $difference);
            }

            return CashHandover::query()->create([
                'expected_cash'    => $expected,
                'counted_cash'     => $counted,
                'difference'       => $difference,
                'idempotency_key'  => $idempotencyKey,
                'driver_id'        => $driver->id,
                'trip_id'          => $tripId,
                'from_journal_id'  => $from->id,
                'to_journal_id'    => $to->id,
                'transfer_move_id' => $transfer->id,
                'shortage_move_id' => $shortage?->id,
                'company_id'       => $companyId,
                'creator_id'       => Auth::id(),
            ]);
        });
    }

    protected function postTransfer(Driver $driver, Journal $from, Journal $to, float $amount): Move
    {
        $general = $this->generalJournal((int) $driver->company_id);

        $move = Move::query()->create([
            'move_type'   => MoveType::ENTRY,
            'state'       => MoveState::DRAFT,
            'company_id'  => $driver->company_id,
            'journal_id'  => $general->id,
            'currency_id' => $from->currency_id ?: $to->currency_id,
            'date'        => now()->toDateString(),
            'reference'   => 'Handover '.$driver->name,
        ]);

        $this->line($move, (int) $to->default_account_id, $amount, 0, 'Cash received');
        $this->line($move, (int) $from->default_account_id, 0, $amount, 'Cash in transit');

        return AccountFacade::confirmMove(AccountFacade::computeAccountMove($move->refresh()));
    }

    protected function postShortage(Driver $driver, Journal $from, float $amount): Move
    {
        $partner = $driver->partner;
        $receivable = $partner?->property_account_receivable_id
            // Accounts belong to companies through accounts_account_companies;
            // there is no company_id column on accounts_accounts.
            ?: Account::withoutGlobalScopes()
                ->whereIn('id', DB::table('accounts_account_companies')
                    ->where('company_id', $driver->company_id)
                    ->select('account_id'))
                ->where('account_type', AccountType::ASSET_RECEIVABLE)
                ->orderBy('id')
                ->value('id');

        if (! $receivable) {
            throw ValidationException::withMessages([
                'account' => __('accounts::collections.errors.no-receivable'),
            ]);
        }

        $general = $this->generalJournal((int) $driver->company_id);

        $move = Move::query()->create([
            'move_type'   => MoveType::ENTRY,
            'state'       => MoveState::DRAFT,
            'company_id'  => $driver->company_id,
            'journal_id'  => $general->id,
            'currency_id' => $from->currency_id,
            'partner_id'  => $partner?->id,
            'date'        => now()->toDateString(),
            'reference'   => 'Driver shortage '.$driver->name,
        ]);

        $this->line($move, (int) $receivable, $amount, 0, 'Driver shortage', $partner?->id);
        $this->line($move, (int) $from->default_account_id, 0, $amount, 'Cash in transit');

        return AccountFacade::confirmMove(AccountFacade::computeAccountMove($move->refresh()));
    }

    protected function line(Move $move, int $accountId, float $debit, float $credit, string $name, ?int $partnerId = null): void
    {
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

    protected function generalJournal(int $companyId): Journal
    {
        $journal = Journal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', JournalType::GENERAL)
            ->orderBy('id')
            ->first();

        if (! $journal) {
            throw ValidationException::withMessages([
                'journal' => __('accounts::collections.errors.no-general-journal'),
            ]);
        }

        return $journal;
    }
}
