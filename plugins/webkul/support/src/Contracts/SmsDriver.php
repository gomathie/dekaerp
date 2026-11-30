<?php

namespace Webkul\Support\Contracts;

interface SmsDriver
{
    public function send(array $options, string $to, string $message): bool;
}
