<?php

namespace App\Support\Demo;

use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Space;
use Systems365\Procedure\Services\DefaultSpaces;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;

/**
 * Two published procedures, written and published through the writer and
 * the publisher, so readers see a real published version.
 */
class DemoProcedures
{
    public function run(DemoPopulator $demo): string
    {
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('procedures') || ! ProceduresAccess::enabledFor($companyId)) {
            return 'skipped: Procedures is not available for this company.';
        }

        $titles = ['Daily sachet machine start-up', 'Loading a delivery truck safely'];

        if (Procedure::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('title', $titles)->exists()) {
            return 'skipped: procedures already there.';
        }

        app(DefaultSpaces::class)->ensureFor($companyId);
        $space = Space::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->firstOrFail();
        $folder = Folder::withoutGlobalScopes()->where('space_id', $space->id)->where('name', 'Factory')->first()
            ?? Folder::query()->create(['space_id' => $space->id, 'name' => 'Factory']);

        $content = [
            [$titles[0], 'Start the filling line at the beginning of a shift.', [
                ['Check the water treatment unit', 'Confirm the RO pressure gauge reads between 8 and 10 bar.'],
                ['Load the film roll', 'Use the roll issued for this shift and write its lot number on the shift sheet.'],
                ['Run ten test sachets', 'Discard them and check the seal and the printed date.'],
            ]],
            [$titles[1], 'Load and secure bags on a Northstar truck.', [
                ['Check the vehicle papers', 'Insurance and roadworthiness must be valid.'],
                ['Load heaviest first', 'Stack bags no higher than the side rails.'],
                ['Strap and sign', 'Strap the load and sign the loading sheet with the driver.'],
            ]],
        ];

        foreach ($content as [$title, $summary, $steps]) {
            $procedure = app(ProcedureWriter::class)->save(null, [
                'folder_id' => $folder->id,
                'title'     => $title,
                'summary'   => $summary,
                'difficulty' => \Systems365\Procedure\Enums\Difficulty::EASY,
                'tags'      => ['demo'],
                'product_ids' => [],
                'steps'     => array_map(fn (array $step): array => ['title' => $step[0], 'body' => $step[1]], $steps),
            ], $demo->user());

            app(Publisher::class)->publish($procedure, $demo->user(), 'First version');
        }

        return '2 procedures published.';
    }
}
