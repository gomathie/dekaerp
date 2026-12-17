<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\ProcedureResource\Schemas;

use Filament\Schemas\Schema;

/**
 * The procedure editor. Empty until plan 14 Task 5 (header fields and the
 * step repeater); every write goes through ProcedureWriter (Task 2).
 */
class ProcedureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([]);
    }
}
