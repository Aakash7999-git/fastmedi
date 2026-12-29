<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Log;

/**
 * Safe development OTP provider. Writes OTP delivery event without leaking secrets in production logs.
 */
class LogOtpProvider implements OtpProviderInterface
{
    public function send(string $destination, string $code, string $purpose): bool
    {
        $maskedDestination = substr($destination, 0, 2).str_repeat('*', max(0, strlen($destination) - 4)).substr($destination, -2);

        if (app()->environment(['local', 'testing'])) {
            Log::info("[OTP:{$purpose}] Dispatched to {$maskedDestination}", ['dev_otp' => $code]);
        } else {
            Log::info("[OTP:{$purpose}] Dispatched to {$maskedDestination} via LogOtpProvider (configure SMS gateway for production).");
        }

        return true;
    }

    public function name(): string
    {
        return 'log';
    }
}
