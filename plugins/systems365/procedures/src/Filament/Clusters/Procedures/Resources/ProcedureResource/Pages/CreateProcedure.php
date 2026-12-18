<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ReadProcedure;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Pages\Concerns\SavesThroughWriter;

class CreateProcedure extends CreateRecord
{
    use SavesThroughWriter;

    protected static string $resource = ProcedureResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return __('procedures::procedures.editor.new-title');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveThroughWriter(null, $data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('procedures::procedures.editor.created');
    }

    /**
     * A new procedure is a draft: the editor sees it as readers will, under
     * the draft banner, with Publish beside it.
     */
    protected function getRedirectUrl(): string
    {
        return ReadProcedure::getUrl(['procedure' => $this->getRecord()->getKey()]);
    }
}
