<?php

namespace Systems365\Partner\Filament\Resources;

use Systems365\Partner\Models\Bank;
use Systems365\Support\Filament\Resources\BankResource as BaseBankResource;

class BankResource extends BaseBankResource
{
    protected static ?string $model = Bank::class;

    protected static bool $shouldRegisterNavigation = false;
}
