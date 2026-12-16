<?php

namespace Systems365\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The fuel bought on a fuel entry (WP-15), and the CO2 one litre of it gives
 * off when burnt (§6b O14).
 */
enum FuelType: string implements HasLabel
{
    case DIESEL = 'diesel';

    case PETROL = 'petrol';

    case LPG = 'lpg';

    public function getLabel(): string
    {
        return __('fleet::records.enums.fuel-type.'.$this->value);
    }

    /**
     * Kilograms of CO2 per litre burnt, tank to exhaust. Rounded published
     * conversion factors (UK government GHG conversion factors, the figures
     * tenders usually cite): diesel 2.68, petrol 2.31, LPG 1.56. One rule:
     * every CO2 figure multiplies litres by this, nowhere else.
     */
    public function co2KgPerLitre(): float
    {
        return match ($this) {
            self::DIESEL => 2.68,
            self::PETROL => 2.31,
            self::LPG    => 1.56,
        };
    }
}
