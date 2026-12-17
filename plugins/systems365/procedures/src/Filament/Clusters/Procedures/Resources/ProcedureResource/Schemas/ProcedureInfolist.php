<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas;

use Filament\Schemas\Schema;

/**
 * Empty until plan 14 Task 5: readers use the read page, which shows the
 * published version, never the draft columns.
 */
class ProcedureInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
