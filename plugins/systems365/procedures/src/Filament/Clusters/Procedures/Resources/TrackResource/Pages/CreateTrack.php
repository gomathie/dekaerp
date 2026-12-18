<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\Concerns\SavesThroughTraining;

class CreateTrack extends CreateRecord
{
    use SavesThroughTraining;

    protected static string $resource = TrackResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveThroughTraining(null, $data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('procedures::training.saved');
    }

    protected function getRedirectUrl(): string
    {
        return TrackResource::getUrl('edit', ['record' => $this->getRecord()->getKey()]);
    }
}
