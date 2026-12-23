<?php

namespace Systems365\Logistics\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProofCaptureChannel: string implements HasLabel
{
    case OFFICE = 'office';

    case STOP_LINK = 'stop_link';

    // The driver's own phone (driver API, 2026-12-23), kept apart from the
    // signed stop link so a proof says which way it came in.
    case MOBILE_APP = 'mobile_app';

    public static function options(): array
    {
        return [
            self::OFFICE->value     => __('logistics::enums/proof-capture-channel.office'),
            self::STOP_LINK->value  => __('logistics::enums/proof-capture-channel.stop_link'),
            self::MOBILE_APP->value => __('logistics::enums/proof-capture-channel.mobile_app'),
        ];
    }

    public function getLabel(): string
    {
        return __('logistics::enums/proof-capture-channel.'.$this->value);
    }
}
