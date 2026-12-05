<?php

namespace Systems365\Account\Facades;

use Illuminate\Support\Facades\Facade;
use Systems365\Account\Models\Move;

/**
 * @method static Move computeAccountMove(Move $record)
 */
class Account extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'account';
    }
}
