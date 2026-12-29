<?php

namespace App\Services\Auth;

interface OtpProviderInterface
{
    public function send(string $destination, string $code, string $purpose): bool;

    public function name(): string;
}
