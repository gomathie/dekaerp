<?php

namespace Systems365\Procedure\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * D-SOP-4: readers see only published procedures. A published procedure is
 * archived, never hard-deleted while a track or a version references it
 * (D-SOP-14).
 */
enum ProcedureState: string implements HasLabel
{
    case DRAFT = 'draft';

    case PUBLISHED = 'published';

    case ARCHIVED = 'archived';

    public function getLabel(): ?string
    {
        return __('procedures::enums/procedure-state.'.$this->value);
    }
}
