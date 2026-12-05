<?php

namespace Systems365\TimeOff\Filament\Clusters\MyTime\Resources\MyTimeOffResource\Schemas;

use Filament\Schemas\Schema;
use Systems365\TimeOff\Filament\Clusters\MyTime\Resources\MyTimeOffResource;

class MyTimeOffForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components((new MyTimeOffResource)->getFormSchema());
    }
}
