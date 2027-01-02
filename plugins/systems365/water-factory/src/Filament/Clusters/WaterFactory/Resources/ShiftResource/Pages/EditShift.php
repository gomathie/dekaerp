<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages;

use Filament\Resources\Pages\EditRecord;
use Systems365\WaterFactory\Enums\ShiftState;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;
use Systems365\WaterFactory\Models\Shift;

class EditShift extends EditRecord
{
    protected static string $resource = ShiftResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $shift = $this->getRecord();

        if ($shift instanceof Shift && $shift->state !== ShiftState::DRAFT) {
            $this->redirect($this->getResource()::getUrl('view', ['record' => $shift]));
        }
    }

    /**
     * Saving returns to the view page; without a title of our own the
     * person saw no word that the change was kept (Blue Springs, 2027-01-02).
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return __('water-factory::filament/clusters/water-factory/resources/shift.saved');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
