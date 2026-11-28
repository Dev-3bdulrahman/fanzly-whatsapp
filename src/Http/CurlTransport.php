<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Http;

use Fanzly\WhatsApp\Contracts\HttpTransportInterface;
use Fanzly\WhatsApp\Exceptions\FanzlyException;

/**
 * Zero-dependency PHP cURL HTTP transport for Fanzly API calls.
 */
final class CurlTransport implements HttpTransportInterface
{
    public function __construct(
        private readonly int $timeoutSeconds = 30,
        private readonly bool $verifySsl = true,
    ) {}

    public function request(string $method, string $url, array $headers = [], array $body = []): HttpResponse
    {
        $ch = curl_init();
        if ($ch === false) {
            throw new FanzlyException('Failed to initialize cURL session.');
        }

        $formattedHeaders = [];
        foreach ($headers as $name => $value) {
            $formattedHeaders[] = "{$name}: {$value}";
        }

        $method = strtoupper($method);
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeoutSeconds),
            CURLOPT_HTTPHEADER => $formattedHeaders,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ];

        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } elseif ($method !== 'GET') {
            $options[CURLOPT_CUSTOMREQUEST] = $method;
            if ($body !== []) {
                $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
        }

        curl_setopt_array($ch, $options);

        $startedAt = hrtime(true);
        $rawBody = curl_exec($ch);
        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        if ($rawBody === false) {
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            curl_close($ch);

            throw new FanzlyException("HTTP transport error ({$errno}): {$error}");
        }

        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string) $rawBody, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        return new HttpResponse(
            statusCode: $statusCode,
            data: $decoded,
            rawBody: (string) $rawBody,
            durationMs: $durationMs,
        );
    }
}

