<?php

namespace Systems365\Sale\Services;

use Systems365\Support\Services\CompanySms;

class Msg91Service
{
    public function __construct(private CompanySms $companySms) {}

    public function send(string $mobile, string $message, ?int $companyId = null): bool
    {
        return $this->companySms->send($companyId, $mobile, $message);
    }
}
