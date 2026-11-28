<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Laravel\Http\Controllers;

use Fanzly\WhatsApp\Exceptions\FanzlyException;
use Fanzly\WhatsApp\Laravel\Services\FanzlyManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Single-page UI controller and AJAX API endpoints for the Fanzly package.
 */
class FanzlyDashboardController extends Controller
{
    public function __construct(private readonly FanzlyManager $fanzly) {}

    public function index(Request $request): View
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        $settings = $this->fanzly->getSettings();

        return view('fanzly::dashboard', [
            'locale' => $locale,
            'isRtl' => $locale === 'ar',
            'settings' => $settings,
            'stats' => $this->fanzly->stats(),
            'logs' => $this->fanzly->recentLogs(25),
            'campaigns' => $this->fanzly->recentCampaigns(15),
        ]);
    }

    public function setLocale(Request $request, string $locale): RedirectResponse|JsonResponse
    {
        $locale = in_array($locale, ['ar', 'en'], true) ? $locale : 'en';
        $request->session()->put('fanzly_locale', $locale);
        app()->setLocale($locale);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'locale' => $locale]);
        }

        return redirect()->route('fanzly.dashboard');
    }

    public function saveSettings(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'base_url' => ['required', 'url', 'max:255'],
            'api_token' => ['nullable', 'string', 'max:255'],
            'default_country_code' => ['nullable', 'string', 'max:10'],
            'default_test_phone' => ['nullable', 'string', 'max:30'],
            'otp_on_registration' => ['nullable', 'boolean'],
            'otp_on_login' => ['nullable', 'boolean'],
            'otp_on_reset' => ['nullable', 'boolean'],
            'otp_length' => ['required', 'integer', 'min:4', 'max:10'],
            'otp_numeric' => ['nullable', 'boolean'],
            'otp_resend_cooldown' => ['required', 'integer', 'min:10', 'max:600'],
            'campaign_delay_ms' => ['required', 'integer', 'min:0', 'max:10000'],
            'campaign_use_queue' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'base_url' => $validated['base_url'],
            'api_token' => (string) ($validated['api_token'] ?? ''),
            'default_country_code' => (string) ($validated['default_country_code'] ?? '+20'),
            'default_test_phone' => (string) ($validated['default_test_phone'] ?? ''),
            'otp_on_registration' => $request->boolean('otp_on_registration'),
            'otp_on_login' => $request->boolean('otp_on_login'),
            'otp_on_reset' => $request->boolean('otp_on_reset'),
            'otp_length' => (int) $validated['otp_length'],
            'otp_numeric' => $request->boolean('otp_numeric'),
            'otp_resend_cooldown' => (int) $validated['otp_resend_cooldown'],
            'campaign_delay_ms' => (int) $validated['campaign_delay_ms'],
            'campaign_use_queue' => $request->boolean('campaign_use_queue'),
        ];

        $saved = $this->fanzly->saveSettings($payload);

        return response()->json([
            'success' => true,
            'message' => __('fanzly::fanzly.settings_saved'),
            'settings' => $saved,
        ]);
    }

    public function checkConnection(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $token = $request->input('api_token');
        $baseUrl = $request->input('base_url');

        $result = $this->fanzly->verifyConnection(
            is_string($token) && trim($token) !== '' ? trim($token) : null,
            is_string($baseUrl) && trim($baseUrl) !== '' ? trim($baseUrl) : null,
        );

        return response()->json([
            'success' => $result['authenticated'],
            'data' => $result,
            'message' => $result['authenticated']
                ? __('fanzly::fanzly.connection_verified')
                : __('fanzly::fanzly.connection_failed', ['reason' => $result['message']]),
            'stats' => $this->fanzly->stats(),
            'logs' => $this->fanzly->recentLogs(25),
        ], $result['authenticated'] ? 200 : 422);
    }

    public function checkWhatsAppNumber(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $phone = $request->input('phone');
        $probeMessage = $request->input('probe_message');

        try {
            $result = $this->fanzly->verifyWhatsAppNumber(
                is_string($phone) && trim($phone) !== '' ? trim($phone) : null,
                is_string($probeMessage) && trim($probeMessage) !== '' ? trim($probeMessage) : null,
            );

            return response()->json([
                'success' => $result['active'],
                'data' => $result,
                'message' => $result['active']
                    ? __('fanzly::fanzly.whatsapp_number_active', ['status' => $result['status']])
                    : __('fanzly::fanzly.whatsapp_number_inactive', ['reason' => $result['message']]),
                'stats' => $this->fanzly->stats(),
                'logs' => $this->fanzly->recentLogs(25),
            ], $result['active'] ? 200 : 422);
        } catch (FanzlyException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => $e->getResponseData(),
            ], max(400, $e->getStatusCode() ?: 422));
        }
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'length' => ['nullable', 'integer', 'min:4', 'max:10'],
            'numeric' => ['nullable', 'boolean'],
        ]);

        try {
            $data = $this->fanzly->sendOtp(
                phone: $validated['phone'],
                length: isset($validated['length']) ? (int) $validated['length'] : null,
                numeric: $request->has('numeric') ? $request->boolean('numeric') : null,
            );

            return response()->json([
                'success' => true,
                'message' => __('fanzly::fanzly.otp_sent_success'),
                'data' => $data,
                'stats' => $this->fanzly->stats(),
                'logs' => $this->fanzly->recentLogs(25),
            ]);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'code' => ['required', 'string', 'max:20'],
        ]);

        try {
            $data = $this->fanzly->verifyOtp($validated['phone'], $validated['code']);
            $verified = !empty($data['success']);

            return response()->json([
                'success' => $verified,
                'verified' => $verified,
                'message' => $verified
                    ? __('fanzly::fanzly.otp_verified_success')
                    : (string) ($data['message'] ?? __('fanzly::fanzly.otp_verified_failed')),
                'data' => $data,
                'stats' => $this->fanzly->stats(),
                'logs' => $this->fanzly->recentLogs(25),
            ], $verified ? 200 : 422);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function checkOtpStatus(Request $request, string $messageId): JsonResponse
    {
        $this->applyLocale($request);

        try {
            $data = $this->fanzly->getOtpStatus($messageId);

            return response()->json([
                'success' => true,
                'data' => $data,
                'logs' => $this->fanzly->recentLogs(25),
            ]);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function sendWhatsApp(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:4096'],
        ]);

        try {
            $data = $this->fanzly->sendWhatsApp(
                phone: $validated['phone'],
                message: $validated['message'],
            );

            return response()->json([
                'success' => true,
                'message' => __('fanzly::fanzly.whatsapp_sent_success'),
                'data' => $data,
                'stats' => $this->fanzly->stats(),
                'logs' => $this->fanzly->recentLogs(25),
            ]);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function checkWhatsAppStatus(Request $request, string $messageId): JsonResponse
    {
        $this->applyLocale($request);

        try {
            $data = $this->fanzly->getWhatsAppStatus($messageId);

            return response()->json([
                'success' => true,
                'data' => $data,
                'logs' => $this->fanzly->recentLogs(25),
            ]);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function launchCampaign(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'recipients' => ['nullable', 'string'],
            'recipients_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'message_template' => ['required', 'string', 'max:4096'],
            'delay_ms' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'use_queue' => ['nullable', 'boolean'],
        ]);

        $rawRecipients = (string) ($validated['recipients'] ?? '');
        if ($request->hasFile('recipients_file')) {
            $fileContent = @file_get_contents($request->file('recipients_file')->getRealPath());
            if (is_string($fileContent)) {
                $rawRecipients = trim($rawRecipients . "\n" . $fileContent);
            }
        }

        if (trim($rawRecipients) === '') {
            return response()->json([
                'success' => false,
                'message' => __('fanzly::fanzly.campaign_recipients_required'),
            ], 422);
        }

        try {
            $summary = $this->fanzly->launchCampaign(
                name: (string) ($validated['name'] ?? ''),
                recipients: $rawRecipients,
                messageTemplate: $validated['message_template'],
                delayMs: isset($validated['delay_ms']) ? (int) $validated['delay_ms'] : null,
                useQueue: $request->has('use_queue') ? $request->boolean('use_queue') : null,
            );

            return response()->json([
                'success' => true,
                'message' => $summary['status'] === 'queued'
                    ? __('fanzly::fanzly.campaign_queued_success', ['total' => $summary['total']])
                    : __('fanzly::fanzly.campaign_completed_success', ['sent' => $summary['sent'], 'total' => $summary['total']]),
                'data' => $summary,
                'campaigns' => $this->fanzly->recentCampaigns(15),
                'stats' => $this->fanzly->stats(),
                'logs' => $this->fanzly->recentLogs(25),
            ]);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function campaignDetails(Request $request, int $id): JsonResponse
    {
        $this->applyLocale($request);
        $campaign = $this->fanzly->findCampaign($id);

        if (!$campaign) {
            return response()->json(['success' => false, 'message' => 'Campaign not found.'], 404);
        }

        return response()->json(['success' => true, 'data' => $campaign]);
    }

    public function logs(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        return response()->json([
            'success' => true,
            'stats' => $this->fanzly->stats(),
            'logs' => $this->fanzly->recentLogs(30, $request->query('type')),
            'campaigns' => $this->fanzly->recentCampaigns(15),
        ]);
    }

    /**
     * Public-safe widget endpoint for [fanzly_register_otp] / [fanzly_login_otp] / [fanzly_reset_otp].
     */
    public function widgetSendOtp(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'context' => ['nullable', 'in:registration,login,reset'],
        ]);

        $context = (string) ($validated['context'] ?? 'registration');
        $allowPreview = $request->boolean('preview') && auth()->check();
        if (!$this->fanzly->isContextEnabled($context) && !$allowPreview) {
            return response()->json([
                'success' => false,
                'message' => __('fanzly::fanzly.otp_context_disabled'),
            ], 403);
        }

        try {
            $data = $this->fanzly->sendOtp($validated['phone']);

            return response()->json([
                'success' => true,
                'message' => __('fanzly::fanzly.otp_sent_success'),
                'data' => [
                    'message_id' => $data['message_id'] ?? null,
                    'status' => $data['status_text'] ?? $data['status'] ?? 'queued',
                ],
            ]);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    public function widgetVerifyOtp(Request $request): JsonResponse
    {
        $this->applyLocale($request);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'code' => ['required', 'string', 'max:20'],
            'context' => ['nullable', 'in:registration,login,reset'],
        ]);

        $context = (string) ($validated['context'] ?? 'registration');
        $allowPreview = $request->boolean('preview') && auth()->check();
        if (!$this->fanzly->isContextEnabled($context) && !$allowPreview) {
            return response()->json([
                'success' => false,
                'message' => __('fanzly::fanzly.otp_context_disabled'),
            ], 403);
        }

        try {
            $data = $this->fanzly->verifyOtp($validated['phone'], $validated['code']);
            $verified = !empty($data['success']);

            return response()->json([
                'success' => $verified,
                'phone' => $data['phone'] ?? $validated['phone'],
                'verification_token' => $data['verification_token'] ?? null,
                'message' => $verified
                    ? __('fanzly::fanzly.otp_verified_success')
                    : (string) ($data['message'] ?? __('fanzly::fanzly.otp_verified_failed')),
            ], $verified ? 200 : 422);
        } catch (FanzlyException $e) {
            return $this->errorResponse($e);
        }
    }

    private function resolveLocale(Request $request): string
    {
        $sessionLocale = $request->session()->get('fanzly_locale');
        if (is_string($sessionLocale) && in_array($sessionLocale, ['ar', 'en'], true)) {
            return $sessionLocale;
        }

        $configured = (string) config('fanzly.default_locale', 'auto');
        if (in_array($configured, ['ar', 'en'], true)) {
            return $configured;
        }

        $appLocale = app()->getLocale();

        return in_array($appLocale, ['ar', 'en'], true) ? $appLocale : 'ar';
    }

    private function applyLocale(Request $request): void
    {
        app()->setLocale($this->resolveLocale($request));
    }

    private function errorResponse(FanzlyException $e): JsonResponse
    {
        $status = $e->getStatusCode();
        if ($status < 400 || $status > 599) {
            $status = 422;
        }

        return response()->json([
            'success' => false,
            'message' => $e->getMessage(),
            'data' => $e->getResponseData(),
        ], $status);
    }
}

