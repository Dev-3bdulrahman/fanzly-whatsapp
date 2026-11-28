<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Services;

use Fanzly\WhatsApp\Client\FanzlyClient;
use Fanzly\WhatsApp\Contracts\HttpTransportInterface;
use Fanzly\WhatsApp\Exceptions\FanzlyException;
use Fanzly\WhatsApp\Laravel\Jobs\SendCampaignMessageJob;
use Fanzly\WhatsApp\Laravel\Repositories\CampaignRepository;
use Fanzly\WhatsApp\Laravel\Repositories\LogRepository;
use Fanzly\WhatsApp\Laravel\Repositories\SettingsRepository;
use Fanzly\WhatsApp\Shortcodes\ShortcodeRenderer;
use Illuminate\Support\Facades\View;

/**
 * Central Laravel orchestrator combining FanzlyClient, settings, logs, campaigns, and shortcodes.
 */
class FanzlyManager
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly LogRepository $logs,
        private readonly CampaignRepository $campaigns,
        private readonly ShortcodeRenderer $shortcodes,
        private readonly ?HttpTransportInterface $transport = null,
    ) {}

    public function client(?string $tokenOverride = null, ?string $baseUrlOverride = null): FanzlyClient
    {
        $cfg = $this->settings->all();
        $token = $tokenOverride !== null ? trim($tokenOverride) : (string) ($cfg['api_token'] ?? '');
        $baseUrl = $baseUrlOverride !== null ? trim($baseUrlOverride) : (string) ($cfg['base_url'] ?? FanzlyClient::DEFAULT_BASE_URL);

        return new FanzlyClient(
            apiToken: $token,
            baseUrl: $baseUrl,
            transport: $this->transport,
            timeoutSeconds: (int) config('fanzly.timeout', 30),
            verifySsl: (bool) config('fanzly.verify_ssl', true),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        return $this->settings->all();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveSettings(array $input): array
    {
        return $this->settings->saveMany($input);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function sendOtp(string $phone, ?int $length = null, ?bool $numeric = null, array $extra = []): array
    {
        $cfg = $this->settings->all();
        $client = $this->client();
        $normalized = $client->normalizePhone($phone, (string) ($cfg['default_country_code'] ?? ''));
        $len = $length ?? (int) ($cfg['otp_length'] ?? 6);
        $num = $numeric ?? (bool) ($cfg['otp_numeric'] ?? true);

        try {
            $result = $client->sendOtp($normalized !== '' ? $normalized : $phone, $len, $num, $extra);
            $this->logs->record(
                type: 'otp_send',
                phone: $normalized !== '' ? $normalized : $phone,
                messageId: $result['message_id'] ?? null,
                senderType: 'system',
                status: (string) ($result['status_text'] ?? $result['status'] ?? 'queued'),
                latencyMs: (int) ($result['latency_ms'] ?? 0),
                requestPayload: ['phone' => $normalized, 'length' => $len, 'numeric' => $num],
                responsePayload: $result,
            );

            return $result;
        } catch (FanzlyException $e) {
            $this->logs->record(
                type: 'otp_send',
                phone: $normalized !== '' ? $normalized : $phone,
                messageId: null,
                senderType: 'system',
                status: 'failed',
                requestPayload: ['phone' => $normalized, 'length' => $len, 'numeric' => $num],
                responsePayload: $e->getResponseData(),
                errorMessage: $e->getMessage(),
            );
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyOtp(string $phone, string $code): array
    {
        $cfg = $this->settings->all();
        $client = $this->client();
        $normalized = $client->normalizePhone($phone, (string) ($cfg['default_country_code'] ?? ''));

        try {
            $result = $client->verifyOtp($normalized !== '' ? $normalized : $phone, $code);
            $verified = !empty($result['success']);

            $this->logs->record(
                type: 'otp_verify',
                phone: $normalized !== '' ? $normalized : $phone,
                messageId: $result['message_id'] ?? null,
                senderType: null,
                status: $verified ? 'verified' : 'invalid',
                latencyMs: (int) ($result['latency_ms'] ?? 0),
                requestPayload: ['phone' => $normalized],
                responsePayload: $result,
            );

            if ($verified) {
                $result['verification_token'] = $this->shortcodes->createVerificationToken(
                    $normalized !== '' ? $normalized : $phone,
                    $this->signingSecret(),
                    (int) ($cfg['otp_token_ttl'] ?? 900),
                );
                $result['phone'] = $normalized !== '' ? $normalized : $phone;
            }

            return $result;
        } catch (FanzlyException $e) {
            $this->logs->record(
                type: 'otp_verify',
                phone: $normalized !== '' ? $normalized : $phone,
                messageId: null,
                senderType: null,
                status: 'failed',
                requestPayload: ['phone' => $normalized],
                responsePayload: $e->getResponseData(),
                errorMessage: $e->getMessage(),
            );
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getOtpStatus(string $messageId): array
    {
        $result = $this->client()->getOtpStatus($messageId);
        if (isset($result['status'])) {
            $this->logs->updateStatusByMessageId($messageId, (string) $result['status']);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function sendWhatsApp(string $phone, string $message): array
    {
        $cfg = $this->settings->all();
        $client = $this->client();
        $normalized = $client->normalizePhone($phone, (string) ($cfg['default_country_code'] ?? ''));
        $sender = FanzlyClient::SENDER_CUSTOM;

        try {
            $result = $client->sendWhatsApp($normalized !== '' ? $normalized : $phone, $message);
            $this->logs->record(
                type: 'whatsapp_send',
                phone: $normalized !== '' ? $normalized : $phone,
                messageId: $result['message_id'] ?? null,
                senderType: $sender,
                status: (string) ($result['status_text'] ?? $result['status'] ?? 'queued'),
                latencyMs: (int) ($result['latency_ms'] ?? 0),
                requestPayload: ['phone' => $normalized, 'sender_type' => $sender],
                responsePayload: $result,
            );

            return $result;
        } catch (FanzlyException $e) {
            $this->logs->record(
                type: 'whatsapp_send',
                phone: $normalized !== '' ? $normalized : $phone,
                messageId: null,
                senderType: $sender,
                status: 'failed',
                requestPayload: ['phone' => $normalized, 'sender_type' => $sender],
                responsePayload: $e->getResponseData(),
                errorMessage: $e->getMessage(),
            );
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getWhatsAppStatus(string|int $messageId): array
    {
        $result = $this->client()->getWhatsAppStatus($messageId);
        if (isset($result['status'])) {
            $this->logs->updateStatusByMessageId((string) $messageId, (string) $result['status']);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyConnection(?string $tokenOverride = null, ?string $baseUrlOverride = null): array
    {
        $result = $this->client($tokenOverride, $baseUrlOverride)->verifyConnection();

        $this->logs->record(
            type: 'connection_check',
            phone: null,
            messageId: null,
            senderType: null,
            status: !empty($result['authenticated']) ? 'connected' : 'failed',
            latencyMs: (int) ($result['latency_ms'] ?? 0),
            requestPayload: ['base_url' => $result['base_url']],
            responsePayload: $result,
            errorMessage: empty($result['authenticated']) ? (string) $result['message'] : null,
        );

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyWhatsAppNumber(?string $testPhone = null, ?string $probeMessage = null): array
    {
        $cfg = $this->settings->all();
        $client = $this->client();
        $phone = trim((string) ($testPhone ?? $cfg['default_test_phone'] ?? ''));
        $normalized = $client->normalizePhone($phone, (string) ($cfg['default_country_code'] ?? ''));

        $result = $client->verifyWhatsAppNumber(
            $normalized !== '' ? $normalized : $phone,
            $probeMessage,
        );

        $this->logs->record(
            type: 'whatsapp_check',
            phone: $result['phone'] ?? $phone,
            messageId: $result['message_id'] ?? null,
            senderType: FanzlyClient::SENDER_CUSTOM,
            status: !empty($result['active']) ? 'active' : 'failed',
            requestPayload: ['phone' => $result['phone'] ?? $phone, 'sender_type' => 'custom'],
            responsePayload: $result,
            errorMessage: empty($result['active']) ? (string) $result['message'] : null,
        );

        return $result;
    }

    /**
     * Launch a WhatsApp campaign (immediately or via Laravel queue).
     *
     * @param  string|array<int, string|array<string, mixed>>  $recipients
     * @return array<string, mixed>
     */
    public function launchCampaign(
        string $name,
        string|array $recipients,
        string $messageTemplate,
        ?int $delayMs = null,
        ?bool $useQueue = null,
    ): array {
        $cfg = $this->settings->all();
        $client = $this->client();
        $sender = FanzlyClient::SENDER_CUSTOM;
        $delay = $delayMs ?? (int) ($cfg['campaign_delay_ms'] ?? 350);
        $queued = $useQueue ?? (bool) ($cfg['campaign_use_queue'] ?? false);
        $parsedRecipients = $client->parseRecipients($recipients, (string) ($cfg['default_country_code'] ?? ''));

        $campaignId = $this->campaigns->create(
            name: $name !== '' ? $name : ('Campaign ' . date('Y-m-d H:i')),
            senderType: $sender,
            messageTemplate: $messageTemplate,
            recipients: $parsedRecipients,
            delayMs: $delay,
            status: $queued ? 'queued' : 'running',
        );

        if ($queued) {
            foreach ($parsedRecipients as $index => $recipient) {
                $personalized = $client->renderTemplate($messageTemplate, $recipient);
                SendCampaignMessageJob::dispatch(
                    campaignId: $campaignId,
                    phone: $recipient['phone'],
                    name: $recipient['name'] ?? '',
                    message: $personalized,
                )->delay(now()->addMilliseconds($index * max(0, $delay)));
            }

            return [
                'campaign_id' => $campaignId,
                'status' => 'queued',
                'total' => count($parsedRecipients),
                'sent' => 0,
                'failed' => 0,
                'results' => [],
            ];
        }

        $summary = $client->sendCampaign(
            recipients: $parsedRecipients,
            messageTemplate: $messageTemplate,
            delayMs: $delay,
        );

        $this->campaigns->complete(
            campaignId: $campaignId,
            sentCount: $summary['sent'],
            failedCount: $summary['failed'],
            results: $summary['results'],
            status: 'completed',
        );

        $this->logs->record(
            type: 'campaign',
            phone: $summary['total'] . ' recipients',
            messageId: $campaignId > 0 ? (string) $campaignId : null,
            senderType: $sender,
            status: $summary['failed'] === $summary['total'] ? 'failed' : 'completed',
            requestPayload: ['name' => $name, 'total' => $summary['total'], 'sender_type' => $sender],
            responsePayload: ['sent' => $summary['sent'], 'failed' => $summary['failed']],
        );

        return array_merge($summary, [
            'campaign_id' => $campaignId,
            'status' => 'completed',
        ]);
    }

    public function isContextEnabled(string $context = 'registration'): bool
    {
        $cfg = $this->settings->all();

        return match (strtolower($context)) {
            'registration', 'register' => (bool) ($cfg['otp_on_registration'] ?? false),
            'login' => (bool) ($cfg['otp_on_login'] ?? false),
            'reset', 'forgot_password' => (bool) ($cfg['otp_on_reset'] ?? false),
            default => false,
        };
    }

    /**
     * Render a single shortcode tag (e.g. 'fanzly_register_otp').
     *
     * @param  array<string, string>  $attributes
     */
    public function renderShortcode(string $tag = ShortcodeRenderer::SHORTCODE_REGISTER, array $attributes = []): string
    {
        $context = match (strtolower($tag)) {
            ShortcodeRenderer::SHORTCODE_LOGIN => 'login',
            ShortcodeRenderer::SHORTCODE_RESET => 'reset',
            default => 'registration',
        };

        $force = filter_var($attributes['force'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if (!$force && !$this->isContextEnabled($context)) {
            return '';
        }

        $cfg = $this->settings->all();
        $length = (int) ($attributes['length'] ?? $cfg['otp_length'] ?? 6);
        $numeric = isset($attributes['numeric'])
            ? filter_var($attributes['numeric'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($cfg['otp_numeric'] ?? true);

        if (View::exists('fanzly::shortcodes.otp-widget')) {
            return View::make('fanzly::shortcodes.otp-widget', [
                'context' => $context,
                'tag' => $tag,
                'length' => $length,
                'numeric' => $numeric,
                'cooldown' => (int) ($cfg['otp_resend_cooldown'] ?? 60),
                'defaultCountryCode' => (string) ($cfg['default_country_code'] ?? '+20'),
                'sendEndpoint' => route('fanzly.widget.send-otp'),
                'verifyEndpoint' => route('fanzly.widget.verify-otp'),
            ])->render();
        }

        return $this->shortcodes->renderStandaloneWidget($context, [
            'locale' => app()->getLocale(),
            'otp_length' => $length,
            'default_country_code' => $cfg['default_country_code'] ?? '+20',
            'csrf_token' => csrf_token(),
            'send_endpoint' => route('fanzly.widget.send-otp'),
            'verify_endpoint' => route('fanzly.widget.verify-otp'),
        ]);
    }

    public function parseShortcodes(string $content): string
    {
        return $this->shortcodes->parseContent(
            $content,
            fn (string $tag, array $attributes): string => $this->renderShortcode($tag, $attributes),
        );
    }

    public function verifyRegistrationToken(string $phone, string $token): bool
    {
        $cfg = $this->settings->all();
        $normalized = $this->client()->normalizePhone($phone, (string) ($cfg['default_country_code'] ?? ''));

        return $this->shortcodes->verifyVerificationToken(
            $normalized !== '' ? $normalized : $phone,
            $token,
            $this->signingSecret(),
        );
    }

    public function recentLogs(int $limit = 25, ?string $type = null): array
    {
        return $this->logs->recent($limit, $type);
    }

    public function recentCampaigns(int $limit = 15): array
    {
        return $this->campaigns->recent($limit);
    }

    public function stats(): array
    {
        return $this->logs->stats();
    }

    public function findCampaign(int $campaignId): ?array
    {
        return $this->campaigns->find($campaignId);
    }

    private function signingSecret(): string
    {
        return (string) config('app.key', $this->settings->get('api_token', 'fanzly-secret'));
    }
}

