<?php

namespace Systems365\Fleet\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Support\Contracts\HasLabel;

/**
 * How often a fleet contract costs its recurring amount (O1).
 */
enum ContractPeriod: string implements HasLabel
{
    case MONTHLY = 'monthly';

    case YEARLY = 'yearly';

    public function getLabel(): string
    {
        return __('fleet::records.enums.contract-period.'.$this->value);
    }

    /**
     * The start of the period after the one starting on $start. No overflow:
     * a contract starting on 31 January is next due on 28 or 29 February,
     * not in March.
     */
    public function next(CarbonInterface $start): CarbonImmutable
    {
        $start = CarbonImmutable::instance($start)->startOfDay();

        return $this === self::MONTHLY
            ? $start->addMonthNoOverflow()
            : $start->addYearNoOverflow();
    }
}
