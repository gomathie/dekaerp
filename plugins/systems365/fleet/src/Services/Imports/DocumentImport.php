<?php

namespace Systems365\Fleet\Services\Imports;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\SpreadsheetImport;

/**
 * Vehicle and driver papers from a spreadsheet (Logistics WP-21 with WP-14):
 * one row per paper, because a vehicle carries several (insurance,
 * roadworthiness, permits) and a column per paper on the vehicle row would
 * hold only one of each.
 *
 * A row names its vehicle by registration or its driver by licence number,
 * looked up in the import's company only. Everything else is the Document
 * model's own saving hook (type fits the subject, expiry not before issue,
 * company from the parent), so the import meets the same refusals as the
 * form, and DocumentChecker reads an imported paper like a typed one.
 *
 * Contract amounts and scans are not imported: an amount needs
 * view_financials_fleet_document, and a scan cannot travel in a cell.
 * Both are added on the document afterwards.
 *
 * Only the DEKA template: ERPNext and Odoo keep no vehicle papers in a shape
 * worth mapping, so no source is claimed that was never seen.
 */
class DocumentImport extends SpreadsheetImport
{
    public function __construct(protected ?int $companyId) {}

    public static function columns(): array
    {
        return [
            'vehicle_registration' => ['required' => false, 'rules' => 'nullable|string|max:64', 'example' => ['GT-4521-24', '']],
            'driver_licence'       => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['', 'GH-DL-0012345']],
            'type'                 => ['required' => true,  'rules' => 'required|in:'.implode(',', array_column(DocumentType::cases(), 'value')), 'example' => ['insurance', 'licence']],
            'number'               => ['required' => false, 'rules' => 'nullable|string|max:255', 'example' => ['POL-88231', 'GH-DL-0012345']],
            'issued_at'            => ['required' => false, 'rules' => 'nullable|date', 'example' => ['2026-01-01', '2024-07-01']],
            'expires_at'           => ['required' => false, 'rules' => 'nullable|date', 'example' => ['2026-12-31', '2027-06-30']],
            'notes'                => ['required' => false, 'rules' => 'nullable|string|max:2000', 'example' => ['Comprehensive cover', '']],
        ];
    }

    /**
     * The same checks as the Documents Create button, plus Fleet on for this
     * company and membership of it: a role's permission is true for every
     * company id.
     */
    protected function authorize(): void
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $this->companyId
            || ! $user->can('create', Document::class)
            || ! FleetAccess::enabledFor($this->companyId)
            || ! app(CompanyContext::class)->mayWriteTo($this->companyId)
        ) {
            throw new AuthorizationException;
        }
    }

    protected function normalise(array $attributes): array
    {
        $type = str_replace([' ', '-'], '_', strtolower($attributes['type']));

        // The American spelling is what most exports write.
        $attributes['type'] = $type === 'license' ? DocumentType::LICENCE->value : $type;
        $attributes['issued_at'] = static::dateValue($attributes['issued_at']);
        $attributes['expires_at'] = static::dateValue($attributes['expires_at']);

        return $attributes;
    }

    protected function importRow(array $attributes, int $rowNumber): ?string
    {
        $registration = $attributes['vehicle_registration'];
        $licence = $attributes['driver_licence'];

        if (filled($registration) === filled($licence)) {
            return __('fleet::imports.errors.document-subject', ['row' => $rowNumber]);
        }

        if (filled($registration)) {
            $vehicleId = $this->vehicleId($registration);

            if ($vehicleId === null) {
                return __('fleet::imports.errors.unknown-vehicle', ['row' => $rowNumber, 'registration' => $registration]);
            }

            $subject = ['vehicle_id' => $vehicleId];
        } else {
            $driverIds = $this->driverIds($licence);

            if ($driverIds === []) {
                return __('fleet::imports.errors.unknown-driver', ['row' => $rowNumber, 'licence' => $licence]);
            }

            // Drivers have no unique licence key; picking one of two would
            // file the paper on whichever came first.
            if (count($driverIds) > 1) {
                return __('fleet::imports.errors.ambiguous-driver', ['row' => $rowNumber, 'licence' => $licence]);
            }

            $subject = ['driver_id' => $driverIds[0]];
        }

        // A second upload of the same file must add nothing.
        if ($this->alreadyRecorded($subject, $attributes)) {
            return __('fleet::imports.errors.duplicate-document', ['row' => $rowNumber]);
        }

        try {
            DB::transaction(function () use ($subject, $attributes): void {
                $document = Document::query()->create($subject + [
                    'type'       => $attributes['type'],
                    'number'     => $attributes['number'] ?: null,
                    'issued_at'  => $attributes['issued_at'] ?: null,
                    'expires_at' => $attributes['expires_at'] ?: null,
                    'notes'      => $attributes['notes'] ?: null,
                ]);

                $this->afterRow($document, $attributes);
            });
        } catch (ValidationException $exception) {
            return __('fleet::imports.errors.document-refused', [
                'row'    => $rowNumber,
                'reason' => collect($exception->errors())->flatten()->first(),
            ]);
        }

        return null;
    }

    /**
     * Read past the scopes and held to the import's company, never the
     * session's; deleted vehicles do not take new papers.
     */
    protected function vehicleId(string $registration): ?int
    {
        $id = Vehicle::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $this->companyId)
            ->whereRaw('LOWER(registration_no) = ?', [mb_strtolower(trim($registration))])
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * @return array<int, int>
     */
    protected function driverIds(string $licence): array
    {
        return Driver::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $this->companyId)
            ->whereRaw('LOWER(license_number) = ?', [mb_strtolower(trim($licence))])
            ->limit(2)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * The same subject, type, number and expiry, not deleted.
     *
     * @param  array<string, int>  $subject
     * @param  array<string, string>  $attributes
     */
    protected function alreadyRecorded(array $subject, array $attributes): bool
    {
        $query = Document::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('company_id', $this->companyId)
            ->where($subject)
            ->where('type', $attributes['type']);

        filled($attributes['number'])
            ? $query->whereRaw('LOWER(number) = ?', [mb_strtolower($attributes['number'])])
            : $query->whereNull('number');

        filled($attributes['expires_at'])
            ? $query->whereDate('expires_at', substr($attributes['expires_at'], 0, 10))
            : $query->whereNull('expires_at');

        return $query->exists();
    }
}
