<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Services\DefaultSpaces;
use Systems365\Support\Models\Company;

/**
 * 2026-12-24 (user): every company that has Procedures gets the default
 * spaces Company rules, Legal and agreements, Letters, and Guides and
 * procedures. DefaultSpaces skips a company without the grant, keeps any
 * space already there under the same name, and marks each company once, so
 * this is safe to re-run.
 *
 * A read-only company refuses no-user writes (platform-billing guard,
 * protected); it is skipped and logged, never forced, in its own savepoint.
 * It is offered the spaces again on its next grant change.
 */
return new class extends Migration
{
    public function up(): void
    {
        $spaces = app(DefaultSpaces::class);

        Company::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function (Company $company) use ($spaces): void {
                try {
                    DB::transaction(fn () => $spaces->ensureFor((int) $company->getKey()));
                } catch (ValidationException) {
                    Log::warning('Default procedure spaces skipped: the company refused the write.', [
                        'company_id' => $company->getKey(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        // The spaces may already hold folders and procedures.
    }
};
