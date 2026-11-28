<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Rules;

use Closure;
use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Laravel validation rule to confirm that a phone number passed Fanzly OTP verification.
 */
class FanzlyOtpVerified implements ValidationRule
{
    public function __construct(
        private readonly ?string $phone = null,
        private readonly string $context = 'registration',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $manager = app(FanzlyManager::class);

        if (!$manager->isContextEnabled($this->context)) {
            return;
        }

        $phone = $this->phone ?? (string) request()->input('fanzly_otp_verified_phone', '');
        $token = (string) ($value ?: request()->input('fanzly_otp_token', ''));

        if ($phone === '' || $token === '' || !$manager->verifyRegistrationToken($phone, $token)) {
            $fail(__('fanzly::fanzly.otp_verification_required'));
        }
    }
}

