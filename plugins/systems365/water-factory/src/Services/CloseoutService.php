<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Account\Enums\MoveState;
use Systems365\Account\Enums\MoveType;
use Systems365\Account\Models\Move;
use Systems365\Account\Services\CashHandoverService;
use Systems365\Account\Services\DriverCollections;
use Systems365\Fleet\Models\Driver;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\Stop;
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

        // Replay is per trip: a key matched on its own could hand back another
        // trip's closeout (review 2026-12-16).
        $existing = Closeout::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('trip_id', $trip->id)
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

            // No customer return here. The delivery was completed for the
            // delivered quantity only (DeliveryQuantities), so returned,
            // short and damaged goods never left the warehouse in the books;
            // they stay on the open backorder. Returning them from the
            // customer created stock from nothing (review 2026-12-16).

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
            $tripCustomerIds = $this->tripCustomerIds($trip);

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

                // Only a posted customer invoice of a customer this trip
                // delivered to, and never more than it still owes: any
                // company invoice or amount was accepted before (review
                // 2026-12-16).
                if ($invoice->move_type !== MoveType::OUT_INVOICE
                    || $invoice->state !== MoveState::POSTED
                    || (! in_array((int) $invoice->partner_id, $tripCustomerIds, true)
                        && ! in_array((int) $invoice->commercial_partner_id, $tripCustomerIds, true))) {
                    throw ValidationException::withMessages([
                        'collections' => __('water-factory::exceptions.invoice-not-on-trip'),
                    ]);
                }

                $amount = round((float) $row['amount'], 4);

                if (($row['method'] ?? '') !== 'credit'
                    && ($amount <= 0 || $amount - (float) $invoice->amount_residual > 0.005)) {
                    throw ValidationException::withMessages([
                        'collections' => __('water-factory::exceptions.amount-out-of-range'),
                    ]);
                }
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

    /**
     * @return list<int>
     */
    protected function tripCustomerIds(Trip $trip): array
    {
        $shipmentIds = Stop::withoutGlobalScopes()
            ->where('trip_id', $trip->id)
            ->where('company_id', $trip->company_id)
            ->pluck('shipment_id')
            ->filter()
            ->all();

        return Shipment::withoutGlobalScopes()
            ->whereIn('id', $shipmentIds)
            ->where('company_id', $trip->company_id)
            ->pluck('customer_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
