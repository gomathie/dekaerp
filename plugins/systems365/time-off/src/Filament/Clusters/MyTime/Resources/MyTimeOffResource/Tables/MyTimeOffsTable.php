<?php

namespace Systems365\TimeOff\Filament\Clusters\MyTime\Resources\MyTimeOffResource\Tables;

use Filament\Tables\Table;
use Systems365\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource;

class MyTimeOffsTable
{
    public static function configure(Table $table): Table
    {
        return $table = TimeOffResource::table($table);
    }
}
