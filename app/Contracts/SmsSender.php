<?php

namespace App\Contracts;

interface SmsSender
{
    /**
     * Send an SMS message to a recipient mobile number.
     */
    public function send(string $to, string $message): void;
}
