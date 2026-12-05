<?php

namespace Systems365\Partner\Filament\Resources\PartnerResource\Support;

use Systems365\Support\Filament\Contributions\AbstractSchemaRegistry;

class PartnerSchemaRegistry extends AbstractSchemaRegistry
{
    protected static function scope(): string
    {
        return 'partner';
    }
}
