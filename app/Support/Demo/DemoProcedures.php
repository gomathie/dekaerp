<?php

namespace App\Support\Demo;

use Systems365\Procedure\Enums\Difficulty;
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

        $content = $demo->profile()->procedures();
        $titles = array_column($content, 'title');

        if ($content === []) {
            return 'skipped: this demo has no procedures.';
        }

        if (Procedure::withoutGlobalScopes()->where('company_id', $companyId)->whereIn('title', $titles)->exists()) {
            return 'skipped: procedures already there.';
        }

        app(DefaultSpaces::class)->ensureFor($companyId);
        $space = Space::withoutGlobalScopes()->where('company_id', $companyId)->orderBy('id')->firstOrFail();

        foreach ($content as ['title' => $title, 'summary' => $summary, 'folder' => $folderName, 'steps' => $steps]) {
            $folder = Folder::withoutGlobalScopes()->where('space_id', $space->id)->where('name', $folderName)->first()
                ?? Folder::query()->create(['space_id' => $space->id, 'name' => $folderName]);

            $procedure = app(ProcedureWriter::class)->save(null, [
                'folder_id'   => $folder->id,
                'title'       => $title,
                'summary'     => $summary,
                'difficulty'  => Difficulty::EASY,
                'tags'        => ['demo'],
                'product_ids' => [],
                'steps'       => array_map(fn (array $step): array => ['title' => $step[0], 'body' => $step[1]], $steps),
            ], $demo->user());

            app(Publisher::class)->publish($procedure, $demo->user(), 'First version');
        }

        return count($content).' procedure(s) published.';
    }
}
