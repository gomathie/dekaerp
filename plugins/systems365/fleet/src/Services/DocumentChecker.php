<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;

/**
 * The only place that decides whether a vehicle or driver document is
 * expired or expiring (Logistics plan WP-14).
 *
 * - Per subject and type only the current paper counts: one with no expiry
 *   date, else the one expiring last. An old insurance replaced by a new one
 *   is history, not a problem.
 * - Expired: expires_at before today. Expiring: within the company's
 *   document_alert_days (fleet_company_settings). No expiry date: fine.
 * - A missing paper is not an expired one. Dispatch never refuses a vehicle
 *   for having no insurance row yet; the widget counts it separately.
 *
 * Logistics' dispatch asks issues() and decides warn or block from its own
 * document_check setting (D17); Fleet decides nothing about trips.
 */
class DocumentChecker
{
    public const EXPIRED = 'expired';

    public const EXPIRING = 'expiring';

    public const VALID = 'valid';

    public const NO_EXPIRY = 'no-expiry';

    /**
     * @var array<int, int>
     */
    protected array $alertDays = [];

    public function alertDays(int $companyId): int
    {
        return $this->alertDays[$companyId] ??= (int) (CompanySetting::forCompany($companyId)->document_alert_days ?? 30);
    }

    public function status(Document $document, ?CarbonInterface $on = null): string
    {
        if ($document->expires_at === null) {
            return self::NO_EXPIRY;
        }

        $today = ($on ?? now())->copy()->startOfDay();

        if ($document->expires_at->lt($today)) {
            return self::EXPIRED;
        }

        if ($document->expires_at->lte($today->copy()->addDays($this->alertDays((int) $document->company_id)))) {
            return self::EXPIRING;
        }

        return self::VALID;
    }

    /**
     * The current paper of one type for a vehicle or a driver. Read past the
     * scopes, held to the subject's own key: dispatch may act from another
     * active company, and a scoped read would then find nothing.
     */
    public function current(int $subjectId, DocumentType $type, string $subject = 'vehicle'): ?Document
    {
        return $this->pick(Document::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where($subject === 'driver' ? 'driver_id' : 'vehicle_id', $subjectId)
            ->where('type', $type->value)
            ->get())->first();
    }

    /**
     * Expired and expiring papers of a trip's vehicle and driver.
     *
     * @return list<array{document: Document, state: string, message: string}>
     */
    public function issues(?Vehicle $vehicle, ?Driver $driver, ?CarbonInterface $on = null): array
    {
        $issues = [];

        foreach ([[$vehicle, 'vehicle_id'], [$driver, 'driver_id']] as [$subject, $key]) {
            if (! $subject) {
                continue;
            }

            // The subject's own company: a document filed under another
            // company is not this vehicle's paper.
            $documents = Document::withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where($key, $subject->getKey())
                ->where('company_id', $subject->company_id)
                ->get();

            foreach ($this->pick($documents) as $document) {
                $state = $this->status($document, $on);

                if (in_array($state, [self::EXPIRED, self::EXPIRING], true)) {
                    $issues[] = [
                        'document' => $document,
                        'state'    => $state,
                        'message'  => $this->message($document, $state),
                    ];
                }
            }
        }

        return $issues;
    }

    /**
     * @return list<array{document: Document, state: string, message: string}>
     */
    public function expired(?Vehicle $vehicle, ?Driver $driver, ?CarbonInterface $on = null): array
    {
        return array_values(array_filter(
            $this->issues($vehicle, $driver, $on),
            fn (array $issue): bool => $issue['state'] === self::EXPIRED,
        ));
    }

    public function message(Document $document, string $state): string
    {
        return __('fleet::records.checker.'.$state, [
            'subject' => $document->vehicle_id
                ? __('fleet::records.checker.vehicle', ['name' => $document->subjectName()])
                : __('fleet::records.checker.driver', ['name' => $document->subjectName()]),
            'type' => $document->type?->getLabel() ?? '',
            'date' => $document->expires_at?->toFormattedDateString() ?? '',
        ]);
    }

    /**
     * The figures behind the expiring-documents widget and the Overview
     * attention item, for the companies in scope. CompanyScope does the
     * company cut; nothing here lifts it. A company id narrows it further
     * (the Overview counts the current company only).
     *
     * @return array{expired: int, expiring: int, missing: int}
     */
    public function summary(?int $companyId = null): array
    {
        $documents = Document::query()->when($companyId, fn ($query) => $query->where('company_id', $companyId))->get();
        $expired = 0;
        $expiring = 0;

        foreach ($documents->groupBy(fn (Document $document): string => $document->vehicle_id ? 'v'.$document->vehicle_id : 'd'.$document->driver_id) as $group) {
            foreach ($this->pick($group) as $document) {
                match ($this->status($document)) {
                    self::EXPIRED  => $expired++,
                    self::EXPIRING => $expiring++,
                    default        => null,
                };
            }
        }

        $missing = Vehicle::query()->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->where('is_active', true)->whereNotIn('id', $documents->pluck('vehicle_id')->filter()->unique())->count()
            + Driver::query()->when($companyId, fn ($query) => $query->where('company_id', $companyId))
                ->where('is_active', true)->whereNotIn('id', $documents->pluck('driver_id')->filter()->unique())->count();

        return ['expired' => $expired, 'expiring' => $expiring, 'missing' => $missing];
    }

    /**
     * One paper per type: no expiry wins, else the latest expiry.
     *
     * @param  Collection<int, Document>  $documents
     * @return Collection<int, Document>
     */
    protected function pick(Collection $documents): Collection
    {
        return $documents
            ->groupBy(fn (Document $document): string => $document->type?->value ?? '')
            ->map(fn (Collection $sameType): Document => $sameType
                ->sortByDesc(fn (Document $document): string => $document->expires_at?->toDateString() ?? '9999-12-31')
                ->first())
            ->values();
    }
}
