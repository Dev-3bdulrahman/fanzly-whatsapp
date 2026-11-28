<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Client;

use Fanzly\WhatsApp\Contracts\HttpTransportInterface;
use Fanzly\WhatsApp\Exceptions\FanzlyAuthenticationException;
use Fanzly\WhatsApp\Exceptions\FanzlyException;
use Fanzly\WhatsApp\Exceptions\FanzlyValidationException;
use Fanzly\WhatsApp\Http\CurlTransport;
use Fanzly\WhatsApp\Http\HttpResponse;

/**
 * Pure PHP client for the Fanzly.net OTP & WhatsApp API.
 *
 * Works standalone in any PHP 8.2+ project or inside Laravel via FanzlyManager.
 */
class FanzlyClient
{
    public const DEFAULT_BASE_URL = 'https://fanzly.net';
    public const SENDER_CUSTOM = 'custom';

    private string $baseUrl;
    private string $apiToken;
    private HttpTransportInterface $transport;

    public function __construct(
        string $apiToken = '',
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?HttpTransportInterface $transport = null,
        int $timeoutSeconds = 30,
        bool $verifySsl = true,
    ) {
        $this->apiToken = trim($apiToken);
        $this->baseUrl = rtrim(trim($baseUrl) !== '' ? trim($baseUrl) : self::DEFAULT_BASE_URL, '/');
        $this->transport = $transport ?? new CurlTransport($timeoutSeconds, $verifySsl);
    }

    public function withToken(string $apiToken): self
    {
        return new self($apiToken, $this->baseUrl, $this->transport);
    }

    public function withBaseUrl(string $baseUrl): self
    {
        return new self($this->apiToken, $baseUrl, $this->transport);
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getApiToken(): string
    {
        return $this->apiToken;
    }

    /**
     * Send an OTP code to a WhatsApp phone number via POST /api/v1/otp/send.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function sendOtp(
        string $phone,
        int $length = 6,
        bool $numeric = true,
        array $extra = [],
    ): array {
        $normalized = $this->normalizePhone($phone);
        if ($normalized === '') {
            throw new FanzlyValidationException('Phone number is required.', ['phone' => ['Phone number is required.']]);
        }

        $payload = array_merge($extra, [
            'phone' => $normalized,
            'length' => max(4, min(10, $length)),
            'numeric' => $numeric,
        ]);

        $response = $this->request('POST', '/api/v1/otp/send', $payload);

        return $this->extractSuccessfulData($response);
    }

    /**
     * Verify an OTP code via POST /api/v1/otp/verify.
     *
     * @return array<string, mixed>
     */
    public function verifyOtp(string $phone, string $code): array
    {
        $normalized = $this->normalizePhone($phone);
        $code = trim($code);

        if ($normalized === '' || $code === '') {
            throw new FanzlyValidationException('Phone number and OTP code are required.');
        }

        $response = $this->request('POST', '/api/v1/otp/verify', [
            'phone' => $normalized,
            'code' => $code,
        ]);

        // /api/v1/otp/verify may return 200 or 4xx with {"success": false, "message": "Invalid OTP code"}
        if ($response->statusCode === 401 || $response->statusCode === 403) {
            throw new FanzlyAuthenticationException(
                (string) ($response->data['error'] ?? $response->data['message'] ?? 'Invalid API Key'),
                $response->statusCode,
                $response->data,
            );
        }

        if ($response->statusCode === 422) {
            throw new FanzlyValidationException(
                (string) ($response->data['message'] ?? 'Validation failed'),
                is_array($response->data['error'] ?? null) ? $response->data['error'] : ($response->data['errors'] ?? []),
                422,
                $response->data,
            );
        }

        return array_merge($response->data, [
            'http_status' => $response->statusCode,
            'latency_ms' => $response->durationMs,
        ]);
    }

    /**
     * Check OTP message delivery status via GET /api/v1/otp/status/{id}.
     *
     * @return array<string, mixed>
     */
    public function getOtpStatus(string $messageId): array
    {
        $messageId = trim($messageId);
        if ($messageId === '') {
            throw new FanzlyValidationException('Message ID is required.');
        }

        $response = $this->request('GET', '/api/v1/otp/status/' . rawurlencode($messageId));

        return $this->extractSuccessfulData($response);
    }

    /**
     * Send a direct WhatsApp message via POST /api/v1/whatsapp/send
     * using the account owner's connected WhatsApp number (sender_type=custom).
     *
     * @return array<string, mixed>
     */
    public function sendWhatsApp(
        string $phone,
        string $message,
    ): array {
        $normalized = $this->normalizePhone($phone);
        $message = trim($message);

        if ($normalized === '' || $message === '') {
            throw new FanzlyValidationException('Phone number and message content are required.');
        }

        $response = $this->request('POST', '/api/v1/whatsapp/send', [
            'phone' => $normalized,
            'message' => $message,
            'sender_type' => self::SENDER_CUSTOM,
        ]);

        return $this->extractSuccessfulData($response);
    }

    /**
     * Check WhatsApp message delivery status via GET /api/v1/whatsapp/status/{id}.
     *
     * @return array<string, mixed>
     */
    public function getWhatsAppStatus(string|int $messageId): array
    {
        $id = trim((string) $messageId);
        if ($id === '') {
            throw new FanzlyValidationException('Message ID is required.');
        }

        $response = $this->request('GET', '/api/v1/whatsapp/status/' . rawurlencode($id));

        return $this->extractSuccessfulData($response);
    }

    /**
     * Verify connectivity and API token authentication with the Fanzly platform.
     *
     * Probes GET /api/v1/otp/status/__fanzly_connection_probe__:
     *  - 404 ("Message not found") or 200 => reachable & API token authenticated.
     *  - 401/403 ("Invalid API Key") => reachable, invalid/missing token.
     *
     * @return array{
     *   connected: bool,
     *   authenticated: bool,
     *   status_code: int,
     *   latency_ms: int,
     *   message: string,
     *   base_url: string
     * }
     */
    public function verifyConnection(): array
    {
        if ($this->apiToken === '') {
            return [
                'connected' => false,
                'authenticated' => false,
                'status_code' => 0,
                'latency_ms' => 0,
                'message' => 'API token is empty.',
                'base_url' => $this->baseUrl,
            ];
        }

        try {
            $response = $this->request('GET', '/api/v1/otp/status/__fanzly_connection_probe__');

            if ($response->statusCode === 401 || $response->statusCode === 403) {
                return [
                    'connected' => true,
                    'authenticated' => false,
                    'status_code' => $response->statusCode,
                    'latency_ms' => $response->durationMs,
                    'message' => (string) ($response->data['error'] ?? $response->data['message'] ?? 'Invalid API Key'),
                    'base_url' => $this->baseUrl,
                ];
            }

            if ($response->statusCode === 404 || $response->isSuccessful()) {
                return [
                    'connected' => true,
                    'authenticated' => true,
                    'status_code' => $response->statusCode,
                    'latency_ms' => $response->durationMs,
                    'message' => 'Connected and authenticated with Fanzly.',
                    'base_url' => $this->baseUrl,
                ];
            }

            return [
                'connected' => false,
                'authenticated' => false,
                'status_code' => $response->statusCode,
                'latency_ms' => $response->durationMs,
                'message' => (string) ($response->data['error'] ?? $response->data['message'] ?? "Unexpected HTTP {$response->statusCode}"),
                'base_url' => $this->baseUrl,
            ];
        } catch (FanzlyException $e) {
            return [
                'connected' => false,
                'authenticated' => false,
                'status_code' => $e->getStatusCode(),
                'latency_ms' => 0,
                'message' => $e->getMessage(),
                'base_url' => $this->baseUrl,
            ];
        }
    }

    /**
     * Verify that the user's custom WhatsApp number/instance is active on Fanzly.
     *
     * Uses sender_type='custom' (the user's own connected WhatsApp number on Fanzly)
     * to dispatch a lightweight verification check to $testPhone and poll its status.
     *
     * @return array{
     *   active: bool,
     *   status: string,
     *   message_id: string|int|null,
     *   phone: string,
     *   sent_at: string|null,
     *   delivered_at: string|null,
     *   message: string,
     *   raw: array<string, mixed>
     * }
     */
    public function verifyWhatsAppNumber(
        string $testPhone,
        ?string $probeMessage = null,
        int $pollAttempts = 2,
        int $pollDelayMs = 1200,
    ): array {
        $normalized = $this->normalizePhone($testPhone);
        if ($normalized === '') {
            throw new FanzlyValidationException('A test phone number is required to verify your active WhatsApp sender.');
        }

        $text = $probeMessage ?? ('Fanzly WhatsApp Number Verification (' . date('Y-m-d H:i:s') . ')');

        try {
            $sendResult = $this->sendWhatsApp($normalized, $text);
            $messageId = $sendResult['message_id'] ?? null;
            $status = (string) ($sendResult['status_text'] ?? $sendResult['status'] ?? 'queued');
            $statusPayload = $sendResult;

            if ($messageId !== null && $messageId !== '') {
                for ($i = 0; $i < $pollAttempts; $i++) {
                    if ($pollDelayMs > 0) {
                        usleep($pollDelayMs * 1000);
                    }
                    try {
                        $statusPayload = $this->getWhatsAppStatus($messageId);
                        $status = (string) ($statusPayload['status'] ?? $status);
                        if (in_array($status, ['sent', 'delivered', 'failed'], true)) {
                            break;
                        }
                    } catch (FanzlyException) {
                        break;
                    }
                }
            }

            $isActive = $status !== 'failed' && ($sendResult['status'] ?? '') === 'success';

            return [
                'active' => $isActive,
                'status' => $status,
                'message_id' => $messageId,
                'phone' => $normalized,
                'sent_at' => $statusPayload['sent_at'] ?? null,
                'delivered_at' => $statusPayload['delivered_at'] ?? null,
                'message' => $isActive
                    ? "WhatsApp custom sender is active (status: {$status})."
                    : "WhatsApp custom sender check failed (status: {$status}).",
                'raw' => $statusPayload,
            ];
        } catch (FanzlyException $e) {
            return [
                'active' => false,
                'status' => 'error',
                'message_id' => null,
                'phone' => $normalized,
                'sent_at' => null,
                'delivered_at' => null,
                'message' => $e->getMessage(),
                'raw' => $e->getResponseData(),
            ];
        }
    }

    /**
     * Launch a WhatsApp broadcast campaign across multiple recipients.
     *
     * @param  array<int, string|array<string, mixed>>  $recipients
     * @return array{
     *   total: int,
     *   sent: int,
     *   failed: int,
     *   results: array<int, array<string, mixed>>
     * }
     */
    public function sendCampaign(
        array $recipients,
        string $messageTemplate,
        int $delayMs = 300,
        ?callable $onItem = null,
    ): array {
        $parsedRecipients = $this->parseRecipients($recipients);
        if ($parsedRecipients === []) {
            throw new FanzlyValidationException('At least one valid recipient is required.');
        }

        if (trim($messageTemplate) === '') {
            throw new FanzlyValidationException('Campaign message template cannot be empty.');
        }

        $total = count($parsedRecipients);
        $sent = 0;
        $failed = 0;
        $results = [];

        foreach ($parsedRecipients as $index => $recipient) {
            $phone = $recipient['phone'];
            $personalized = $this->renderTemplate($messageTemplate, $recipient);

            try {
                $response = $this->sendWhatsApp($phone, $personalized);
                $itemResult = [
                    'phone' => $phone,
                    'name' => $recipient['name'] ?? '',
                    'success' => true,
                    'message_id' => $response['message_id'] ?? null,
                    'status' => $response['status_text'] ?? $response['status'] ?? 'queued',
                    'error' => null,
                ];
                $sent++;
            } catch (FanzlyException $e) {
                $itemResult = [
                    'phone' => $phone,
                    'name' => $recipient['name'] ?? '',
                    'success' => false,
                    'message_id' => null,
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
                $failed++;
            }

            $results[] = $itemResult;

            if ($onItem !== null) {
                $onItem($itemResult, $index + 1, $total);
            }

            if ($delayMs > 0 && $index < ($total - 1)) {
                usleep($delayMs * 1000);
            }
        }

        return [
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'results' => $results,
        ];
    }

    /**
     * Parse raw text (newline/comma separated) or array into normalized recipient records.
     *
     * Supports formats like:
     *  - "+201000000000"
     *  - "+201000000000,John Doe"
     *  - ['phone' => '+201000000000', 'name' => 'John Doe']
     *
     * @param  string|array<int, string|array<string, mixed>>  $input
     * @return array<int, array<string, string>>
     */
    public function parseRecipients(string|array $input, string $defaultCountryCode = ''): array
    {
        $lines = is_string($input)
            ? preg_split('/\r\n|\r|\n/', $input) ?: []
            : $input;

        $seen = [];
        $parsed = [];

        foreach ($lines as $item) {
            if (is_array($item)) {
                $rawPhone = (string) ($item['phone'] ?? $item['number'] ?? '');
                $name = trim((string) ($item['name'] ?? ''));
                $extra = array_map(static fn ($v) => (string) $v, $item);
            } else {
                $trimmed = trim((string) $item);
                if ($trimmed === '') {
                    continue;
                }
                // Support "phone,name" or "phone;name" or "phone|name"
                $parts = preg_split('/[,;|]/', $trimmed, 2) ?: [$trimmed];
                $rawPhone = trim($parts[0]);
                $name = isset($parts[1]) ? trim($parts[1]) : '';
                $extra = [];
            }

            $phone = $this->normalizePhone($rawPhone, $defaultCountryCode);
            if ($phone === '' || isset($seen[$phone])) {
                continue;
            }

            $seen[$phone] = true;
            $parsed[] = array_merge($extra, [
                'phone' => $phone,
                'name' => $name,
            ]);
        }

        return $parsed;
    }

    /**
     * Normalize a phone number to international format (e.g. +201000000000).
     */
    public function normalizePhone(string $phone, string $defaultCountryCode = ''): string
    {
        $clean = preg_replace('/[^\d+]/', '', trim($phone)) ?? '';
        if ($clean === '') {
            return '';
        }

        if (str_starts_with($clean, '00')) {
            $clean = '+' . substr($clean, 2);
        }

        if (!str_starts_with($clean, '+')) {
            if ($defaultCountryCode !== '') {
                $cc = '+' . ltrim(preg_replace('/\D/', '', $defaultCountryCode) ?? '', '+');
                $clean = $cc . ltrim($clean, '0');
            } else {
                $clean = '+' . $clean;
            }
        }

        $digits = preg_replace('/\D/', '', $clean) ?? '';
        if (strlen($digits) < 7 || strlen($digits) > 16) {
            return '';
        }

        return '+' . $digits;
    }

    /**
     * @param  array<string, string>  $variables
     */
    public function renderTemplate(string $template, array $variables): string
    {
        $replacements = [];
        foreach ($variables as $key => $value) {
            $replacements['{' . $key . '}'] = $value;
            $replacements['{{' . $key . '}}'] = $value;
        }

        return strtr($template, $replacements);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function request(string $method, string $path, array $body = []): HttpResponse
    {
        if ($this->apiToken === '') {
            throw new FanzlyAuthenticationException('Fanzly API token is not configured.', 401);
        }

        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiToken,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'User-Agent' => 'Fanzly-PHP-SDK/1.0',
        ];

        return $this->transport->request($method, $url, $headers, $body);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractSuccessfulData(HttpResponse $response): array
    {
        if ($response->statusCode === 401 || $response->statusCode === 403) {
            throw new FanzlyAuthenticationException(
                (string) ($response->data['error'] ?? $response->data['message'] ?? 'Invalid API Key'),
                $response->statusCode,
                $response->data,
            );
        }

        if ($response->statusCode === 422) {
            $errors = is_array($response->data['error'] ?? null)
                ? $response->data['error']
                : ($response->data['errors'] ?? []);
            $message = (string) ($response->data['message'] ?? 'Validation failed.');

            throw new FanzlyValidationException($message, is_array($errors) ? $errors : [], 422, $response->data);
        }

        if (!$response->isSuccessful()) {
            $message = (string) ($response->data['error'] ?? $response->data['message'] ?? "Fanzly API error (HTTP {$response->statusCode})");
            throw new FanzlyException($message, $response->statusCode, $response->data);
        }

        return array_merge($response->data, [
            'http_status' => $response->statusCode,
            'latency_ms' => $response->durationMs,
        ]);
    }
}

