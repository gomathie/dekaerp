<?php

namespace Systems365\Account\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentVerificationState: string implements HasLabel
{
    case PENDING = 'pending';

    case VERIFIED = 'verified';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::PENDING  => __('accounts::enums/payment-verification.pending'),
            self::VERIFIED => __('accounts::enums/payment-verification.verified'),
        };
    }
}
