<?php

declare(strict_types=1);

use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;

if (!function_exists('fanzly')) {
    /**
     * Resolve the FanzlyManager instance from the Laravel container.
     */
    function fanzly(): FanzlyManager
    {
        return app(FanzlyManager::class);
    }
}

if (!function_exists('fanzly_shortcode')) {
    /**
     * Render a Fanzly shortcode string (e.g. [fanzly_register_otp]) into HTML.
     */
    function fanzly_shortcode(string $content): string
    {
        if (function_exists('app') && app()->bound(FanzlyManager::class)) {
            return app(FanzlyManager::class)->parseShortcodes($content);
        }

        return $content;
    }
}

if (!function_exists('fanzly_otp_enabled')) {
    /**
     * Check whether OTP is enabled for a given context ('registration', 'login', 'reset').
     */
    function fanzly_otp_enabled(string $context = 'registration'): bool
    {
        if (function_exists('app') && app()->bound(FanzlyManager::class)) {
            return app(FanzlyManager::class)->isContextEnabled($context);
        }

        return false;
    }
}

