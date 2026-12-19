<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\TrackResource\Pages\Concerns\SavesThroughTraining;
use Systems365\Procedure\Models\Track;
use Systems365\Procedure\Services\Training;

class EditTrack extends EditRecord
{
    use SavesThroughTraining;

    protected static string $resource = TrackResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Track $track */
        $track = $this->getRecord();
        $assignees = app(Training::class)->assigneesForForm($track);

        $data['items'] = array_map(
            fn (int $id): array => ['procedure_id' => $id],
            app(Training::class)->itemIds($track),
        );
        $data['role_ids'] = $assignees['role_ids'];
        $data['user_ids'] = $assignees['user_ids'];

        if ($assignees['dropped'] !== []) {
            // Names are typed by people, and a notification body is HTML.
            Notification::make()
                ->warning()
                ->persistent()
                ->title(__('procedures::training.dropped-title'))
                ->body(__('procedures::training.dropped', ['names' => e(implode(', ', $assignees['dropped']))]))
                ->send();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Track $record */
        return $this->saveThroughTraining($record, $data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('procedures::training.saved');
    }

    /**
     * Everyone the track is for, with their progress (Training::teamProgress,
     * which re-checks manage_procedure_track in the track's company).
     *
     * @return list<array{user: mixed, done: int, total: int, started_at: mixed, can_read: bool}>
     */
    public function teamProgress(): array
    {
        /** @var Track $track */
        $track = $this->getRecord();

        return app(Training::class)->teamProgress($track, auth()->user());
    }

    public function getFooter(): ?View
    {
        return view('procedures::filament.pages.track-team', ['rows' => $this->teamProgress()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(function (Track $record): bool {
                    app(Training::class)->delete($record, auth()->user());

                    return true;
                })
                ->successNotification(Notification::make()->success()->title(__('procedures::training.deleted'))),
        ];
    }
}
