<?php

namespace Systems365\Support\Filament\Resources\LetterResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Systems365\Support\Filament\Resources\LetterResource;
use Systems365\Support\Models\Letter;
use Systems365\Support\Services\LetterWriter;

class EditLetter extends EditRecord
{
    protected static string $resource = LetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->using(function (Letter $record): bool {
                    app(LetterWriter::class)->delete($record);

                    return true;
                }),
        ];
    }

    /**
     * @param  Letter  $record
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(LetterWriter::class)->update($record, $data);
    }

    protected function getRedirectUrl(): string
    {
        return LetterResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
