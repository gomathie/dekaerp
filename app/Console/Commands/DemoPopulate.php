<?php

namespace App\Console\Commands;

use App\Support\Demo\DemoPopulator;
use App\Support\Demo\Profiles\AbstractDemoProfile;
use Illuminate\Console\Command;
use Systems365\Support\Models\Company;

/**
 * Fills a company with realistic sample data for the public demo (owner
 * decision 2026-12-26: company #10 is DEKA's official demo company).
 *
 * Every business document goes through the application's own services, so
 * numbering, ledgers and stock stay correct. Each section checks its own
 * demo markers first, so running the command again adds nothing twice.
 */
class DemoPopulate extends Command
{
    protected $signature = 'demo:populate
        {--company=10 : The company to fill}
        {--grant-as= : Email of an active Super Admin; needed only to grant every installed module to the company}
        {--only= : Comma-separated sections to run (default: all)}
        {--profile=water : The kind of demo business (water, tech, service)}';

    protected $description = 'Fill a demo company with sample data through the application services (idempotent).';

    public function handle(DemoPopulator $populator): int
    {
        $company = Company::query()->withoutGlobalScopes()->find((int) $this->option('company'));

        if (! $company) {
            $this->error('Company not found.');

            return self::FAILURE;
        }

        try {
            $profile = AbstractDemoProfile::for((string) $this->option('profile'));
        } catch (\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));

        $report = $populator->run($company, $this->option('grant-as') ?: null, $only, $profile);

        foreach ($report as $section => $outcome) {
            $line = sprintf('%-14s %s', $section, $outcome['message']);

            match ($outcome['status']) {
                'done'    => $this->info($line),
                'skipped' => $this->comment($line),
                default   => $this->error($line),
            };
        }

        return collect($report)->contains(fn (array $outcome): bool => $outcome['status'] === 'failed')
            ? self::FAILURE
            : self::SUCCESS;
    }
}
