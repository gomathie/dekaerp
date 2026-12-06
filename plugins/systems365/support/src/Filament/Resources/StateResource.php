<?php

namespace Systems365\Support\Filament\Resources;

use Filament\Resources\Resource;
use Systems365\Support\Models\State;

class StateResource extends Resource
{
    protected static ?string $model = State::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    protected static ?string $recordTitleAttribute = 'name';
}
