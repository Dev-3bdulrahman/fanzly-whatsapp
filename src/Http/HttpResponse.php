<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Http;

/**
 * Immutable HTTP response value object returned by Fanzly transports.
 */
final class HttpResponse
{
    public function __construct(
        public readonly int $statusCode,
        public readonly array $data,
        public readonly string $rawBody,
        public readonly int $durationMs = 0,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }
}

