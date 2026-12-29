<?php

namespace App\Services\Auth;

use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public function __construct(
        protected OtpProviderInterface $provider
    ) {}

    /**
     * Generates and dispatches an OTP. Returns metadata (includes code only in local debug hint mode).
     *
     * @return array{record: OtpVerification, provider: string, dev_code: ?string}
     */
    public function sendOtp(User $user, string $destination, string $channel = 'mobile', string $purpose = 'registration'): array
    {
        OtpVerification::where('user_id', $user->id)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        $length = (int) config('fastmedi.otp.length', 6);
        $max = (10 ** $length) - 1;
        $code = str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
        $expiryMinutes = (int) config('fastmedi.otp.expiry_minutes', 10);

        $record = OtpVerification::create([
            'user_id' => $user->id,
            'channel' => $channel,
            'destination' => $destination,
            'code_hash' => Hash::make($code),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ]);

        $this->provider->send($destination, $code, $purpose);

        $exposeDev = app()->environment('local') && (bool) config('fastmedi.otp.expose_in_local', false);

        return [
            'record' => $record,
            'provider' => $this->provider->name(),
            'dev_code' => $exposeDev ? $code : null,
        ];
    }

    public function verifyOtp(User $user, string $code, string $channel = 'mobile', string $purpose = 'registration'): bool
    {
        $record = OtpVerification::where('user_id', $user->id)
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $record || $record->isExpired() || $record->attempts >= 5) {
            return false;
        }

        $record->increment('attempts');

        if (! Hash::check(trim($code), $record->code_hash)) {
            return false;
        }

        $record->forceFill(['verified_at' => now()])->save();

        if ($channel === 'mobile') {
            $user->forceFill(['mobile_verified_at' => now()])->save();
        }

        return true;
    }
}
