<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Facades;

use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array sendOtp(string $phone, ?int $length = null, ?bool $numeric = null, array $extra = [])
 * @method static array verifyOtp(string $phone, string $code)
 * @method static array getOtpStatus(string $messageId)
 * @method static array sendWhatsApp(string $phone, string $message)
 * @method static array getWhatsAppStatus(string|int $messageId)
 * @method static array verifyConnection()
 * @method static array verifyWhatsAppNumber(?string $testPhone = null, ?string $probeMessage = null)
 * @method static array launchCampaign(string $name, string|array $recipients, string $messageTemplate, ?int $delayMs = null, ?bool $useQueue = null)
 * @method static array getSettings()
 * @method static array saveSettings(array $input)
 * @method static bool isContextEnabled(string $context = 'registration')
 * @method static string renderShortcode(string $tag = 'fanzly_register_otp', array $attributes = [])
 * @method static string parseShortcodes(string $content)
 * @method static bool verifyRegistrationToken(string $phone, string $token)
 *
 * @see FanzlyManager
 */
class Fanzly extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FanzlyManager::class;
    }
}

