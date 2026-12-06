<?php

namespace Systems365\FullCalendar\Filament\Widgets;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Widgets\Widget;
use Systems365\FullCalendar\Concerns\CanBeConfigured;
use Systems365\FullCalendar\Concerns\InteractsWithEvents;
use Systems365\FullCalendar\Concerns\InteractsWithHeaderActions;
use Systems365\FullCalendar\Concerns\InteractsWithModalActions;
use Systems365\FullCalendar\Concerns\InteractsWithRawJS;
use Systems365\FullCalendar\Concerns\InteractsWithRecord;
use Systems365\FullCalendar\Contracts\HasConfigurations;
use Systems365\FullCalendar\Contracts\HasEvents;
use Systems365\FullCalendar\Contracts\HasHeaderActions;
use Systems365\FullCalendar\Contracts\HasModalActions;
use Systems365\FullCalendar\Contracts\HasRawJs;
use Systems365\FullCalendar\Contracts\HasRecords;

class FullCalendarWidget extends Widget implements HasActions, HasConfigurations, HasEvents, HasForms, HasHeaderActions, HasModalActions, HasRawJs, HasRecords
{
    use CanBeConfigured;
    use InteractsWithActions;
    use InteractsWithEvents;
    use InteractsWithForms;
    use InteractsWithHeaderActions;
    use InteractsWithModalActions;
    use InteractsWithRawJS;
    use InteractsWithRecord;

    protected string $view = 'full-calendar::filament.widgets.full-calendar';

    protected int|string|array $columnSpan = 'full';

    protected function headerActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function modalActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function viewAction(): Action
    {
        return ViewAction::make();
    }

    public function fetchEvents(array $info): array
    {
        return [];
    }

    public function getFormSchema(): array
    {
        return [];
    }
}
