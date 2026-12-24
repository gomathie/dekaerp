<?php

namespace Systems365\Procedure\Listeners;

use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Services\DefaultSpaces;
use Throwable;

/**
 * Gives a company its default library spaces once its module grants change
 * and include Procedures (2026-12-24), the way Inventory gives a warehouse.
 * Runs after the grants commit, so a failure here never undoes a company or
 * a grant: a read-only company is skipped (its guard refuses no-user writes,
 * a protected decision) and any other failure is reported, never swallowed.
 */
class ProvisionDefaultSpacesOnGrant
{
    public function handle(int $companyId): void
    {
        try {
            app(DefaultSpaces::class)->ensureFor($companyId);
        } catch (ValidationException) {
            Log::warning('Default procedure spaces skipped: the company refused the write.', ['company_id' => $companyId]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
