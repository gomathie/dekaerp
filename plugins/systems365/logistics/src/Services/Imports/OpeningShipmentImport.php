<?php

namespace Systems365\Logistics\Services\Imports;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Systems365\Logistics\Enums\LineType;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentEventType;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Models\ServiceType;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Services\ShipmentTotals;
use Systems365\Logistics\Services\ShipmentWorkflow;
use Systems365\Logistics\Support\LogisticsAccess;
use Systems365\Partner\Enums\AccountType;
use Systems365\Partner\Models\Partner;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\SpreadsheetImport;

/**
 * Jobs still running at cutover, from a spreadsheet (WP-21, G8, D13, D20).
 *
 * D13: only the remaining work moves. Each row becomes an opening shipment,
 * created directly at its current state with `is_opening` set and a system
 * event "opened at cutover". Finished or cancelled jobs are refused, and
 * charges are never imported: what was invoiced elsewhere is not billed again.
 *
 * Gated by `create_opening`, the D13 permission, not by plain create:
 * putting a shipment straight into "in transit" skips every workflow check.
 *
 * ERPNext (Shipment) and Odoo (Transfers) headings come from knowledge of
 * ERPNext v15 and Odoo 17, not from a client's file: check them against the
 * first real export.
 */
class OpeningShipmentImport extends SpreadsheetImport
{
    /**
     * States a job can be in at cutover. Draft is not here: an unconfirmed
     * booking is entered as a normal shipment.
     */
    public const OPEN_STATES = ['confirmed', 'awaiting_pickup', 'picked_up', 'in_transit', 'out_for_delivery', 'on_hold'];

    /**
     * ERPNext and Odoo status words onto DEKA states.
     */
    protected const STATE_ALIASES = [
        'draft'                     => 'confirmed',
        'submitted'                 => 'confirmed',
        'booked'                    => 'confirmed',
        'waiting'                   => 'confirmed',
        'waiting_another_operation' => 'confirmed',
        'ready'                     => 'awaiting_pickup',
        'assigned'                  => 'awaiting_pickup',
    ];

    protected const FINISHED_STATES = ['delivered', 'done', 'completed', 'cancelled', 'canceled', 'cancel', 'returned'];

    public function __construct(protected ?int $companyId) {}

    public static function columns(): array
    {
        return [
            'customer'             => ['required' => true,  'rules' => 'required|string|max:255', 'example' => ['Acme Industries Ltd', 'CUST-0002']],
            'customer_reference'   => ['required' => false, 'rules' => 'nullable|string|max:64', 'example' => ['PO-7781', 'JOB-2211']],
            'state'                => ['required' => false, 'rules' => 'nullable|string|max:64', 'example' => ['in_transit', 'confirmed']],
            'service_type'         => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['Road freight', '']],
            'origin'               => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['Tema port', 'Accra warehouse']],
            'destination'          => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['Kumasi', 'Lusaka']],
            'planned_pickup_at'    => ['required' => false, 'rules' => 'nullable|date', 'example' => ['2026-12-10 08:00', '2026-12-20 09:00']],
            'expected_delivery_at' => ['required' => false, 'rules' => 'nullable|date', 'example' => ['2026-12-18 17:00', '2026-12-28 17:00']],
            'description'          => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['Palletised cement', 'Spare parts']],
            'quantity'             => ['required' => false, 'rules' => 'nullable|numeric|min:0', 'example' => ['20', '3']],
            'weight_kg'            => ['required' => false, 'rules' => 'nullable|numeric|min:0', 'example' => ['1000', '120']],
            'volume_m3'            => ['required' => false, 'rules' => 'nullable|numeric|min:0', 'example' => ['12', '1.5']],
            'declared_value'       => ['required' => false, 'rules' => 'nullable|numeric|min:0', 'example' => ['25000', '']],
            'instructions'         => ['required' => false, 'rules' => 'nullable|string|max:2000', 'example' => ['Call before arrival', '']],
        ];
    }

    public static function sources(): array
    {
        return [
            self::SOURCE_DEKA    => [],
            self::SOURCE_ERPNEXT => [
                'delivery_customer'      => 'customer',
                'awb_number'             => 'customer_reference',
                'status'                 => 'state',
                'pickup_date'            => 'planned_pickup_at',
                'pickup_address'         => 'origin',
                'delivery_address'       => 'destination',
                'description_of_content' => 'description',
                'value_of_goods'         => 'declared_value',
            ],
            self::SOURCE_ODOO => [
                'contact'              => 'customer',
                'partner'              => 'customer',
                'reference'            => 'customer_reference',
                'source_document'      => 'customer_reference',
                'status'               => 'state',
                'scheduled_date'       => 'planned_pickup_at',
                'deadline'             => 'expected_delivery_at',
                'source_location'      => 'origin',
                'destination_location' => 'destination',
            ],
        ];
    }

    /**
     * The D13 permission (ShipmentPolicy::createOpening), Logistics on for
     * this company, and membership of it: a role's permission is true for
     * every company id, so membership is the tenant boundary.
     */
    protected function authorize(): void
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $this->companyId
            || ! $user->can('createOpening', Shipment::class)
            || ! LogisticsAccess::enabledFor($this->companyId)
            || ! app(CompanyContext::class)->mayWriteTo($this->companyId)
        ) {
            throw new AuthorizationException;
        }
    }

    protected function normalise(array $attributes): array
    {
        $state = str_replace([' ', '-'], '_', strtolower($attributes['state']));
        $attributes['state'] = $state === '' ? 'confirmed' : (self::STATE_ALIASES[$state] ?? $state);
        $attributes['planned_pickup_at'] = static::dateValue($attributes['planned_pickup_at']);
        $attributes['expected_delivery_at'] = static::dateValue($attributes['expected_delivery_at']);

        return $attributes;
    }

    protected function importRow(array $attributes, int $rowNumber): ?string
    {
        // D13: finished work stays in the old system.
        if (in_array($attributes['state'], self::FINISHED_STATES, true)) {
            return __('logistics::imports.errors.finished', ['row' => $rowNumber]);
        }

        if (! in_array($attributes['state'], self::OPEN_STATES, true)) {
            return __('logistics::imports.errors.unknown-state', [
                'row'    => $rowNumber,
                'state'  => $attributes['state'],
                'states' => implode(', ', self::OPEN_STATES),
            ]);
        }

        $customerIds = $this->customerIds($attributes['customer']);

        if (count($customerIds) !== 1) {
            return __($customerIds === [] ? 'logistics::imports.errors.unknown-customer' : 'logistics::imports.errors.ambiguous-customer', [
                'row'      => $rowNumber,
                'customer' => $attributes['customer'],
            ]);
        }

        $customerId = $customerIds[0];

        // Uploading the same file twice must not open every job twice.
        if (filled($attributes['customer_reference']) && Shipment::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $this->companyId)
            ->where('customer_id', $customerId)
            ->where('is_opening', true)
            ->where('customer_reference', $attributes['customer_reference'])
            ->exists()) {
            return __('logistics::imports.errors.duplicate', ['row' => $rowNumber, 'reference' => $attributes['customer_reference']]);
        }

        $serviceTypeId = null;

        if (filled($attributes['service_type'])) {
            $serviceTypeId = $this->serviceTypeId($attributes['service_type']);

            if ($serviceTypeId === null) {
                return __('logistics::imports.errors.unknown-service-type', ['row' => $rowNumber, 'type' => $attributes['service_type']]);
            }
        }

        DB::transaction(function () use ($attributes, $customerId, $serviceTypeId): void {
            $shipment = Shipment::query()->create([
                'company_id'           => $this->companyId,
                'customer_id'          => $customerId,
                'customer_reference'   => $attributes['customer_reference'] ?: null,
                'service_type_id'      => $serviceTypeId,
                'state'                => $attributes['state'],
                'is_opening'           => true,
                'origin_label'         => $attributes['origin'] ?: null,
                'destination_label'    => $attributes['destination'] ?: null,
                'planned_pickup_at'    => $attributes['planned_pickup_at'] ?: null,
                'expected_delivery_at' => $attributes['expected_delivery_at'] ?: null,
                'declared_value'       => $attributes['declared_value'] !== '' ? $attributes['declared_value'] : null,
                'instructions'         => $attributes['instructions'] ?: null,
            ]);

            if (filled($attributes['description'])) {
                ShipmentLine::query()->create([
                    'shipment_id' => $shipment->id,
                    'line_type'   => LineType::External,
                    'description' => $attributes['description'],
                    'quantity'    => $attributes['quantity'] !== '' ? $attributes['quantity'] : 1,
                    'weight_kg'   => $attributes['weight_kg'] !== '' ? $attributes['weight_kg'] : null,
                    'volume_m3'   => $attributes['volume_m3'] !== '' ? $attributes['volume_m3'] : null,
                ]);

                app(ShipmentTotals::class)->recalculate($shipment);
            }

            app(ShipmentWorkflow::class)->recordEvent($shipment, ShipmentEventType::CREATED, [
                'source' => ShipmentEventSource::SYSTEM,
                'notes'  => __('logistics::imports.opened-at-cutover', ['state' => ShipmentState::from($attributes['state'])->getLabel()]),
            ]);

            $this->afterRow($shipment, $attributes);
        });

        return null;
    }

    /**
     * Contacts of this company or shared ones, by exact name or reference,
     * read past the scopes and filtered by the import's company. More than
     * one match is refused rather than guessed.
     *
     * @return array<int, int>
     */
    protected function customerIds(string $customer): array
    {
        $key = mb_strtolower($customer);

        return Partner::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('account_type', '!=', AccountType::ADDRESS)
            ->where(fn ($query) => $query->where('company_id', $this->companyId)->orWhereNull('company_id'))
            ->where(fn ($query) => $query->whereRaw('LOWER(name) = ?', [$key])->orWhereRaw('LOWER(reference) = ?', [$key]))
            ->limit(2)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    protected function serviceTypeId(string $type): ?int
    {
        $key = mb_strtolower($type);

        $id = ServiceType::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->where('company_id', $this->companyId)->orWhereNull('company_id'))
            ->where(fn ($query) => $query->whereRaw('LOWER(name) = ?', [$key])->orWhereRaw('LOWER(code) = ?', [$key]))
            ->orderByRaw('company_id IS NULL')
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
