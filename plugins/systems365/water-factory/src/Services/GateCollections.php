<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Systems365\Account\Enums\JournalType;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\PaymentType;
use Systems365\Account\Models\Journal;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\DriverCollections;
use Systems365\Account\Services\QuickPayment;
use Systems365\Security\Models\User;
use Systems365\Security\Services\SeatCapacityService;
use Systems365\Support\Models\Company;
use Systems365\WaterFactory\Enums\DifferenceKind;
use Systems365\WaterFactory\Enums\DifferenceState;
use Systems365\WaterFactory\Models\Difference;
use Systems365\WaterFactory\Models\GateCollection;
use Systems365\WaterFactory\Models\GateHandover;
use Systems365\WaterFactory\Models\GateLoad;

/**
 * Security's money at the gate (plan 13 §6.5, A-GF-4, D-GF-16).
 *
 * A collection is only a record of money a guard holds. It becomes a
 * received payment when the office counts it at handover: cash into the
 * office's journal, Mobile Money as a pending payment the office verifies
 * (plan 11's rule). It pays the load's invoice when there is one, otherwise
 * it waits as the customer's credit. A short count is a money difference on
 * the differences list, never a change to anyone's invoice.
 *
 * A guard without a smartphone phones it in: someone with the
 * record-for-others right records it for him. Who holds the money and who
 * typed it are kept apart.
 */
class GateCollections
{
    public const PERMISSION_RECORD = 'create_water_factory_gate::collection';

    public const PERMISSION_FOR_OTHERS = 'record_for_others_water_factory_gate::collection';

    public const PERMISSION_HANDOVER = 'handover_water_factory_gate::collection';

    public const PART = 'security_collections';

    /**
     * @param  array{gate_load_id?: int|string|null, customer_id?: int|string|null, amount: mixed, method: string, reference?: string|null, collected_by_id?: int|string|null, collected_by_name?: string|null}  $data
     */
    public function record(Company $company, array $data, string $submissionKey): GateCollection
    {
        GateSales::guard($company->id, self::PERMISSION_RECORD, self::PART);

        return DB::transaction(function () use ($company, $data, $submissionKey): GateCollection {
            $replay = GateCollection::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('submission_key', $submissionKey)
                ->first();

            if ($replay) {
                return $replay;
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if (! is_numeric($data['amount'] ?? null) || $amount <= 0) {
                throw ValidationException::withMessages(['amount' => __('water-factory::exceptions.amount-above-zero')]);
            }

            $method = (string) ($data['method'] ?? '');

            if (! in_array($method, ['cash', 'momo'], true)) {
                throw ValidationException::withMessages(['method' => __('water-factory::exceptions.collection-method')]);
            }

            $reference = GateSales::text($data['reference'] ?? null, 100);

            if ($method === 'momo' && $reference === null) {
                throw ValidationException::withMessages(['reference' => __('water-factory::exceptions.momo-reference')]);
            }

            $load = null;

            // Mobile Money is posted only against a load's invoice (D-GF-16).
            // Taken without a load it could never be handed over and stayed
            // held for good, so it is refused here, not at handover.
            if ($method === 'momo' && blank($data['gate_load_id'] ?? null)) {
                throw ValidationException::withMessages(['gate_load_id' => __('water-factory::exceptions.momo-needs-load')]);
            }

            if (filled($data['gate_load_id'] ?? null)) {
                $load = GateLoad::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->lockForUpdate()
                    ->find($data['gate_load_id']);

                if (! $load) {
                    throw ValidationException::withMessages(['gate_load_id' => __('water-factory::exceptions.other-company')]);
                }
            }

            $customer = $load
                ? $load->customer_id
                : app(GateSales::class)->customer($company->id, $data['customer_id'] ?? null)->id;

            [$holderId, $holderName, $source] = $this->holder($company->id, $data);

            $collection = GateCollection::query()->forceCreate([
                'company_id'        => $company->id,
                'gate_load_id'      => $load?->id,
                'customer_id'       => $customer,
                'amount'            => $amount,
                'currency_id'       => $company->currency_id,
                'method'            => $method,
                'reference'         => $reference,
                'collected_by_id'   => $holderId,
                'collected_by_name' => $holderName,
                'recorded_by_id'    => Auth::guard('web')->id(),
                'source'            => $source,
                // The phone's own time for a record kept offline; the
                // controller has already checked its window.
                'collected_at'      => ($data['collected_at'] ?? null) instanceof \DateTimeInterface ? $data['collected_at'] : now(),
                'state'             => 'held',
                'submission_key'    => $submissionKey,
            ]);

            if ($load && $load->payment_state === 'unpaid') {
                $load->forceFill(['payment_state' => 'with_security'])->save();
            }

            return $collection;
        });
    }

    /**
     * Who holds the money. Without the record-for-others right it is always
     * the caller, and naming someone else is refused, never ignored. With
     * it, the guard is one of the company's security people, or a typed
     * name for someone with no account (D-GF-16).
     *
     * @return array{0: int|null, 1: string|null, 2: string}
     */
    protected function holder(int $companyId, array $data): array
    {
        $id = $data['collected_by_id'] ?? null;
        $name = GateSales::text($data['collected_by_name'] ?? null, 255);

        if (blank($id) && $name === null) {
            return [Auth::guard('web')->id(), null, 'own'];
        }

        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->can(self::PERMISSION_FOR_OTHERS)) {
            throw ValidationException::withMessages(['collected_by_id' => __('water-factory::exceptions.not-allowed')]);
        }

        if (filled($id) && $name !== null) {
            throw ValidationException::withMessages(['collected_by_id' => __('water-factory::exceptions.holder-one-way')]);
        }

        if ($name !== null) {
            return [null, $name, 'phone'];
        }

        if (! $this->securityPeople($companyId)->contains('id', (int) $id)) {
            throw ValidationException::withMessages(['collected_by_id' => __('water-factory::exceptions.other-company')]);
        }

        return [(int) $id, null, 'phone'];
    }

    /**
     * The company's people who may record gate money: active members holding
     * the record permission in that company. Membership first, since a role
     * is true for every company.
     *
     * @return Collection<int, User>
     */
    public function securityPeople(int $companyId): Collection
    {
        return User::query()
            ->whereIn('id', app(SeatCapacityService::class)->activeMembersQuery($companyId)->select('users.id'))
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->filter(function (User $user) use ($companyId): bool {
                try {
                    return $user->hasPermissionInCompany(self::PERMISSION_RECORD, $companyId);
                } catch (PermissionDoesNotExist) {
                    return false;
                }
            })
            ->values();
    }

    /**
     * The office counts held collections and accepts them. Each becomes a
     * received payment once; a short count leaves a money difference.
     *
     * @param  array<int, int|string>  $collectionIds
     */
    public function handover(Company $company, array $collectionIds, mixed $counted, int $journalId, string $submissionKey): GateHandover
    {
        GateSales::guard($company->id, self::PERMISSION_HANDOVER, self::PART);

        return DB::transaction(function () use ($company, $collectionIds, $counted, $journalId, $submissionKey): GateHandover {
            $replay = GateHandover::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('submission_key', $submissionKey)
                ->first();

            if ($replay) {
                return $replay;
            }

            $ids = array_values(array_unique(array_map(intval(...), $collectionIds)));

            $collections = GateCollection::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereIn('id', $ids)
                ->where('state', 'held')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // A foreign, unknown or already accepted id refuses the whole count.
            if ($ids === [] || $collections->count() !== count($ids)) {
                throw ValidationException::withMessages(['collections' => __('water-factory::exceptions.collection-not-held')]);
            }

            if (! is_numeric($counted) || (float) $counted < 0) {
                throw ValidationException::withMessages(['counted' => __('water-factory::exceptions.amount-above-zero')]);
            }

            $recorded = round((float) $collections->sum('amount'), 2);
            $counted = round((float) $counted, 2);

            if ($counted > $recorded) {
                throw ValidationException::withMessages(['counted' => __('water-factory::exceptions.counted-above-recorded')]);
            }

            $journal = Journal::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereIn('type', [JournalType::CASH, JournalType::BANK])
                ->find($journalId);

            if (! $journal) {
                throw ValidationException::withMessages(['journal_id' => __('water-factory::exceptions.gate-needs-journal')]);
            }

            $handover = GateHandover::query()->forceCreate([
                'company_id'     => $company->id,
                'received_by_id' => Auth::guard('web')->id(),
                'journal_id'     => $journal->id,
                'currency_id'    => $company->currency_id,
                'recorded_total' => $recorded,
                'counted_total'  => $counted,
                'submission_key' => $submissionKey,
            ]);

            foreach ($collections as $collection) {
                $payment = $this->accept($collection, $journal);

                $collection->forceFill([
                    'state'       => 'handed_over',
                    'handover_id' => $handover->id,
                    'payment_id'  => $payment->id,
                ])->save();

                $this->refreshLoad($collection);
            }

            // Short: the money is booked as recorded and the gap is decided
            // later (GF-9). The customer's invoice is never reduced.
            if ($recorded - $counted >= 0.005) {
                $difference = Difference::query()->forceCreate([
                    'company_id'  => $company->id,
                    'kind'        => DifferenceKind::MONEY_SHORT,
                    'source_type' => GateHandover::class,
                    'source_id'   => $handover->id,
                    'amount'      => round($recorded - $counted, 2),
                    'currency_id' => $company->currency_id,
                    'state'       => DifferenceState::OPEN,
                ]);

                $handover->forceFill(['difference_id' => $difference->id])->save();
            }

            return $handover->refresh();
        });
    }

    /** One payment per collection, keyed by it, so it is never posted twice. */
    protected function accept(GateCollection $collection, Journal $journal): Payment
    {
        $invoice = $this->openInvoice($collection);

        if ($collection->method === 'momo') {
            // A typed reference is not money until it is verified (plan 11 D-WF-7).
            if (! $invoice) {
                throw ValidationException::withMessages(['collections' => __('water-factory::exceptions.momo-needs-invoice')]);
            }

            return app(DriverCollections::class)->collectPendingMomo(
                $invoice,
                (float) $collection->amount,
                (string) $collection->reference,
                'gate-collection-'.$collection->id,
            );
        }

        $amount = (float) $collection->amount;

        if ($invoice) {
            $applied = min($amount, QuickPayment::openAmount($invoice));

            if ($applied >= 0.005) {
                $payment = QuickPayment::payCustomerInvoices((int) $collection->customer_id, [$invoice->id => $applied], $journal->id, now()->toDateString());
                $amount = round($amount - $applied, 2);

                if ($amount < 0.005) {
                    return $payment;
                }
            }
        }

        // No invoice yet, or more than it owes: the rest waits as the
        // customer's credit and pays the invoice when it is made.
        return QuickPayment::postReceivedPayment(Payment::query()->create([
            'journal_id'             => $journal->id,
            'company_id'             => $collection->company_id,
            'partner_id'             => $collection->customer_id,
            'currency_id'            => $collection->currency_id,
            'payment_type'           => PaymentType::RECEIVE,
            'partner_type'           => 'customer',
            'amount'                 => $amount,
            'date'                   => now()->toDateString(),
            'memo'                   => __('water-factory::exceptions.gate-collection-memo', ['id' => $collection->id]),
            'payment_method_line_id' => $journal->inboundPaymentMethodLines()->value('id'),
        ]));
    }

    protected function openInvoice(GateCollection $collection): ?Move
    {
        $invoiceId = $collection->gate_load_id
            ? GateLoad::withoutGlobalScopes()->whereKey($collection->gate_load_id)->value('invoice_id')
            : null;

        $invoice = $invoiceId
            ? Move::withoutGlobalScopes()->where('company_id', $collection->company_id)->find($invoiceId)
            : null;

        return $invoice && $invoice->state === MoveState::POSTED && QuickPayment::openAmount($invoice) >= 0.005
            ? $invoice
            : null;
    }

    protected function refreshLoad(GateCollection $collection): void
    {
        if (! $collection->gate_load_id) {
            return;
        }

        $load = GateLoad::withoutGlobalScopes()->find($collection->gate_load_id);
        $invoice = $load?->invoice_id ? Move::withoutGlobalScopes()->find($load->invoice_id) : null;

        if ($load && $invoice && QuickPayment::openAmount($invoice) < 0.005) {
            $load->forceFill(['payment_state' => 'paid'])->save();
        }
    }
}
