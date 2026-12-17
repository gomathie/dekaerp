<?php

namespace Systems365\Fleet\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Exceptions\TelematicsException;
use Systems365\Fleet\Models\CompanySetting;
use Systems365\Fleet\Models\TelematicsRun;
use Systems365\Fleet\Services\TelematicsFleetSync;
use Systems365\Fleet\Services\TelematicsPositions;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Services\CompanyWrites;

/**
 * One company's GPS sync, queued (Fleet plan T5, D21): one job per company, so
 * a slow or failing platform holds up only its own company.
 *
 * Runs with no user, under the company's own context. A company that may
 * not write (read-only: trial ended or invoice overdue) is skipped and
 * logged, never forced. "Too frequent" from the platform is retried later,
 * never at once.
 */
class SyncTelematics implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $timeout = 300;

    /**
     * Seconds before a "too frequent" answer is asked again.
     */
    public const BACK_OFF_SECONDS = 900;

    public function __construct(public int $companyId, public string $kind = TelematicsRun::KIND_FLEET) {}

    public function uniqueId(): string
    {
        return $this->companyId.':'.$this->kind;
    }

    public function handle(): void
    {
        $settings = CompanySetting::forCompany($this->companyId);

        if (! FleetAccess::enabledFor($this->companyId) || ! $settings->hasTelematics()) {
            return;
        }

        try {
            CompanyWrites::assertAllowed($this->companyId);
        } catch (ValidationException) {
            Log::info('fleet.telematics.skipped-read-only', ['company_id' => $this->companyId, 'kind' => $this->kind]);

            return;
        }

        try {
            app(CompanyContext::class)->runFor($this->companyId, fn () => $this->kind === TelematicsRun::KIND_POSITIONS
                ? app(TelematicsPositions::class)->sync($this->companyId, $settings)
                : app(TelematicsFleetSync::class)->syncFleet($this->companyId, $settings));
        } catch (TelematicsException $exception) {
            // Already recorded on the run, without secrets.
            if ($exception->isTooFrequent() && $this->job) {
                $this->release(self::BACK_OFF_SECONDS);
            }
        }
    }
}
