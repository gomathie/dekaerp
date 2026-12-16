<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\PaymentVerificationState;
use Systems365\Account\Models\Move;
use Systems365\Account\Models\Payment;
use Systems365\Account\Services\CashHandoverService;
use Systems365\Account\Services\DriverCollections;
use Systems365\Fleet\Models\Driver;
use Systems365\Inventory\Enums\OperationState;
use Systems365\Inventory\Facades\Inventory as InventoryFacade;
use Systems365\Inventory\Models\Operation;
use Systems365\Logistics\Models\StopLine;
use Systems365\Logistics\Models\Trip;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\PluginManager\Support\PluginEntitlement;
use Systems365\Support\Services\CompanyContext;
use Systems365\WaterFactory\Enums\CloseoutState;
use Systems365\WaterFactory\Models\Closeout;
use Systems365\WaterFactory\Support\WaterFactoryAccess;

/**
 * End-of-trip closeout (plan 13 WF-8). Stock returns, collections and the
 * cash handover commit together. The same submission key returns the
 * stored closeout. Shortage is the driver's, never the customer's.
 */
class CloseoutService
{
    /**
     * @param  list<array{invoice_id: int, amount: float, method: string, reference?: string|null}>  $collections
     */
    public function close(Trip $trip, array $collections, float $countedCash, string $submissionKey): Closeout
    {
        $companyId = (int) $trip->company_id;
        WaterFactoryAccess::ensureEnabled($companyId);
        LogisticsAccess::ensureEnabled($companyId);
        PluginEntitlement::assertForCompany('accounts', $companyId);

        if (! app(CompanyContext::class)->mayWriteTo($companyId)) {
            throw ValidationException::withMessages([
                'company' => __('water-factory::exceptions.other-company'),
            ]);
        }

        $user = Auth::guard('web')->user();

        // The page permission is page_water_factory_closeout_page because the
        // class is CloseoutPage. Checking the short name would refuse a cashier
        // whose role has the generated permission.
        if (! $user?->can('close_water_factory_closeout') && ! $user?->can('page_water_factory_closeout_page')) {
            throw ValidationException::withMessages([
                'permission' => __('water-factory::exceptions.not-allowed'),
            ]);
        }

        $existing = Closeout::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where(function ($query) use ($trip, $submissionKey): void {
                $query->where('trip_id', $trip->id)->orWhere('submission_key', $submissionKey);
            })
            ->first();

        if ($existing?->state === CloseoutState::CLOSED) {
            return $existing;
        }

        return DB::transaction(function () use ($trip, $collections, $countedCash, $submissionKey, $companyId, $user, $existing): Closeout {
            $locked = Closeout::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('trip_id', $trip->id)
                ->lockForUpdate()
                ->first();

            if ($locked?->state === CloseoutState::CLOSED) {
                return $locked;
            }

            $this->returnUndelivered($trip);

            $driver = Driver::withoutGlobalScopes()->find($trip->driver_id);

            if (! $driver || (int) $driver->company_id !== $companyId) {
                throw ValidationException::withMessages([
                    'driver' => __('water-factory::exceptions.needs-driver'),
                ]);
            }

            $cash = 0.0;
            $pending = 0.0;
            $credit = 0.0;
            $paymentIds = [];
            $collectionsService = app(DriverCollections::class);

            foreach ($collections as $index => $row) {
                $invoice = Move::withoutGlobalScopes()
                    ->whereKey($row['invoice_id'])
                    ->where('company_id', $companyId)
                    ->first();

                if (! $invoice) {
                    throw ValidationException::withMessages([
                        'collections' => __('water-factory::exceptions.other-company'),
                    ]);
                }

                $amount = (float) $row['amount'];
                $key = $submissionKey.'-'.$index;

                if (($row['method'] ?? '') === 'cash') {
                    $payment = $collectionsService->collectCash($invoice, $driver, $amount, $key);
                    $cash += $amount;
                    $paymentIds[] = $payment->id;
                } elseif (($row['method'] ?? '') === 'momo') {
                    $payment = $collectionsService->collectPendingMomo($invoice, $amount, (string) ($row['reference'] ?? ''), $key);
                    $pending += $amount;
                    $paymentIds[] = $payment->id;
                } else {
                    $credit += $amount;
                }
            }

            $handover = ($cash <= 0 && $countedCash <= 0)
                ? null
                : app(CashHandoverService::class)->handOver(
                    $driver,
                    $cash,
                    $countedCash,
                    $submissionKey.'-handover',
                    $trip->id,
                );

            $closeout = $locked ?? $existing ?? new Closeout;
            $closeout->forceFill([
                'state'                  => CloseoutState::CLOSED,
                'submission_key'         => $submissionKey,
                'cash_collected'         => $cash,
                'momo_verified'          => 0,
                'momo_pending'           => $pending,
                'credit'                 => $credit,
                'counted_cash'           => $countedCash,
                'shortage'               => max(0, $cash - $countedCash),
                'collection_payment_ids' => $paymentIds,
                'trip_id'                => $trip->id,
                'handover_id'            => $handover?->id,
                'closed_by_id'           => $user?->id,
                'closed_at'              => now(),
                'company_id'             => $companyId,
            ])->save();

            return $closeout->refresh();
        });
    }

    protected function returnUndelivered(Trip $trip): void
    {
        $lines = StopLine::withoutGlobalScopes()
            ->where('trip_id', $trip->id)
            ->where('company_id', $trip->company_id)
            ->get();

        foreach ($lines->groupBy('operation_id') as $operationId => $group) {
            $operation = Operation::withoutGlobalScopes()->find($operationId);

            if (! $operation || $operation->state !== OperationState::DONE) {
                continue;
            }

            $quantities = [];

            foreach ($group as $line) {
                $back = (float) $line->returned_qty;

                if ($back > 0) {
                    $quantities[$line->move_id] = ($quantities[$line->move_id] ?? 0) + $back;
                }
            }

            if ($quantities !== []) {
                $returned = InventoryFacade::createReturn($operation, $quantities);
                InventoryFacade::completeTransfer($returned, true);
            }
        }
    }
}
