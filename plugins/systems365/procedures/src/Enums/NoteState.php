<?php

namespace Systems365\Procedure\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * D-SOP-8: a field note is open until an editor either adds it to the steps
 * (used) or dismisses it. Only FieldNotes moves a note on, and only from
 * open: a handled note is never reopened or handled twice.
 */
enum NoteState: string implements HasLabel
{
    case OPEN = 'open';

    case USED = 'used';

    case DISMISSED = 'dismissed';

    public function getLabel(): ?string
    {
        return __('procedures::checks-and-notes.note-state.'.$this->value);
    }
}
