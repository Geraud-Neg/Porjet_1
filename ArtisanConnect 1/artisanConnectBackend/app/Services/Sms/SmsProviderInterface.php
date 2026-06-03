<?php

namespace App\Services\Sms;

interface SmsProviderInterface
{
    public function sendOTP(string $phone, string $code): bool;
}