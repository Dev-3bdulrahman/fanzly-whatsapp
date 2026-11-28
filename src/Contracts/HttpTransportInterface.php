<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Contracts;

use Fanzly\WhatsApp\Http\HttpResponse;

/**
 * Transport contract allowing pure-PHP cURL or mock transports for testing.
 */
interface HttpTransportInterface
{
    /**
     * Send an HTTP request and return a decoded HttpResponse.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>   $body
     */
    public function request(string $method, string $url, array $headers = [], array $body = []): HttpResponse;
}

