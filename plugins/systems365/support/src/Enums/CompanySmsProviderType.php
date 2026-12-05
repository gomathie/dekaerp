<?php

namespace Systems365\Support\Enums;

enum CompanySmsProviderType: string
{
    case Twilio = 'twilio';
    case AfricasTalking = 'africas_talking';
    case MnotifyBms = 'mnotify_bms';
}
