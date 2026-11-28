<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Http\Middleware;

use Closure;
use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional middleware that expands [fanzly_register_otp], [fanzly_login_otp],
 * and [fanzly_reset_otp] shortcodes automatically in HTML responses.
 */
class ParseFanzlyShortcodes
{
    public function __construct(private readonly FanzlyManager $fanzly) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $contentType = (string) $response->headers->get('Content-Type', '');
        if (!str_contains($contentType, 'text/html')) {
            return $response;
        }

        $content = $response->getContent();
        if (!is_string($content) || !str_contains($content, '[fanzly_')) {
            return $response;
        }

        $response->setContent($this->fanzly->parseShortcodes($content));

        return $response;
    }
}

