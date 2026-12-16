<?php

namespace Systems365\Fleet\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * The papers a vehicle or a driver carries (WP-14). Vehicle types and driver
 * types are kept apart: an insurance on a driver, or a licence on a vehicle,
 * is refused by Document's saving hook.
 */
enum DocumentType: string implements HasLabel
{
    case INSURANCE = 'insurance';

    case ROADWORTHINESS = 'roadworthiness';

    case PERMIT = 'permit';

    case CONTRACT = 'contract';

    case OTHER = 'other';

    case LICENCE = 'licence';

    case MEDICAL = 'medical';

    public function getLabel(): string
    {
        return __('fleet::records.enums.document-type.'.$this->value);
    }

    public function isForVehicle(): bool
    {
        return in_array($this, self::forVehicle(), true);
    }

    public function isForDriver(): bool
    {
        return in_array($this, self::forDriver(), true);
    }

    /**
     * @return list<self>
     */
    public static function forVehicle(): array
    {
        return [self::INSURANCE, self::ROADWORTHINESS, self::PERMIT, self::CONTRACT, self::OTHER];
    }

    /**
     * @return list<self>
     */
    public static function forDriver(): array
    {
        return [self::LICENCE, self::MEDICAL];
    }

    /**
     * @param  list<self>  $cases
     * @return array<string, string>
     */
    public static function options(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
