<?php

namespace Systems365\Support\Contracts;

interface SmsDriver
{
    public function send(array $options, string $to, string $message): bool;
}
