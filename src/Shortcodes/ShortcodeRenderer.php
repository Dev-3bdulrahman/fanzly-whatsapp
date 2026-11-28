<?php

declare(strict_types=1);

namespace Fanzly\WhatsApp\Shortcodes;

/**
 * Pure-PHP Shortcode renderer & HMAC verification token handler.
 *
 * Recognizes:
 *   [fanzly_register_otp]
 *   [fanzly_login_otp]
 *   [fanzly_reset_otp]
 * with optional attributes like length="6" numeric="true" theme="auto".
 */
class ShortcodeRenderer
{
    public const SHORTCODE_REGISTER = 'fanzly_register_otp';
    public const SHORTCODE_LOGIN = 'fanzly_login_otp';
    public const SHORTCODE_RESET = 'fanzly_reset_otp';

    /**
     * Generate a signed verification token after an OTP is confirmed,
     * so registration/login forms can verify server-side without trusting raw inputs.
     */
    public function createVerificationToken(string $phone, string $secret, int $ttlSeconds = 900): string
    {
        $expiresAt = time() + max(60, $ttlSeconds);
        $payload = base64_encode(json_encode([
            'phone' => $phone,
            'exp' => $expiresAt,
        ], JSON_THROW_ON_ERROR));

        $signature = hash_hmac('sha256', $payload, $secret !== '' ? $secret : 'fanzly-default-secret');

        return $payload . '.' . $signature;
    }

    /**
     * Verify a previously signed OTP verification token for a given phone number.
     */
    public function verifyVerificationToken(string $phone, string $token, string $secret): bool
    {
        if (!str_contains($token, '.')) {
            return false;
        }

        [$payload, $signature] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', $payload, $secret !== '' ? $secret : 'fanzly-default-secret');
        if (!hash_equals($expected, $signature)) {
            return false;
        }

        $decoded = json_decode((string) base64_decode($payload, true), true);
        if (!is_array($decoded)) {
            return false;
        }

        if (($decoded['exp'] ?? 0) < time()) {
            return false;
        }

        return ($decoded['phone'] ?? '') === $phone;
    }

    /**
     * Parse shortcode attributes string (e.g. length="6" numeric="true").
     *
     * @return array<string, string>
     */
    public function parseAttributes(string $attrString): array
    {
        $attributes = [];
        if (preg_match_all('/(\w+)\s*=\s*"([^"]*)"/', $attrString, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $attributes[$match[1]] = $match[2];
            }
        }

        return $attributes;
    }

    /**
     * Replace all supported Fanzly shortcodes in an HTML/text string using the provided callback.
     *
     * @param  callable(string $tag, array<string, string> $attributes): string  $renderer
     */
    public function parseContent(string $content, callable $renderer): string
    {
        $pattern = '/\[(fanzly_register_otp|fanzly_login_otp|fanzly_reset_otp)(?:\s+([^\]]*))?\]/i';

        return (string) preg_replace_callback($pattern, function (array $matches) use ($renderer): string {
            $tag = strtolower($matches[1]);
            $attrs = isset($matches[2]) ? $this->parseAttributes($matches[2]) : [];

            return $renderer($tag, $attrs);
        }, $content);
    }

    /**
     * Standalone pure-PHP widget renderer (used outside Laravel or as fallback).
     *
     * @param  array<string, mixed>  $options
     */
    public function renderStandaloneWidget(string $context, array $options = []): string
    {
        $locale = (string) ($options['locale'] ?? 'ar');
        $isAr = $locale === 'ar';
        $dir = $isAr ? 'rtl' : 'ltr';
        $sendEndpoint = htmlspecialchars((string) ($options['send_endpoint'] ?? '/fanzly/widget/send-otp'), ENT_QUOTES, 'UTF-8');
        $verifyEndpoint = htmlspecialchars((string) ($options['verify_endpoint'] ?? '/fanzly/widget/verify-otp'), ENT_QUOTES, 'UTF-8');
        $defaultCode = htmlspecialchars((string) ($options['default_country_code'] ?? '+20'), ENT_QUOTES, 'UTF-8');
        $length = (int) ($options['otp_length'] ?? 6);
        $csrf = htmlspecialchars((string) ($options['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8');
        $widgetId = 'fanzly-otp-' . substr(md5($context . uniqid('', true)), 0, 8);

        $title = $isAr ? 'التحقق من رقم الواتساب (OTP)' : 'WhatsApp Phone Verification (OTP)';
        $phoneLabel = $isAr ? 'رقم الواتساب (مع رمز الدولة)' : 'WhatsApp Number (with country code)';
        $sendBtn = $isAr ? 'إرسال رمز التحقق' : 'Send OTP Code';
        $codeLabel = $isAr ? 'أدخل رمز التحقق' : 'Enter Verification Code';
        $verifyBtn = $isAr ? 'تأكيد الرمز' : 'Verify Code';
        $verifiedText = $isAr ? 'تم التحقق من رقم الواتساب بنجاح ✓' : 'WhatsApp number verified successfully ✓';

        return <<<HTML
<div id="{$widgetId}" dir="{$dir}" class="fanzly-otp-widget" style="border:1px solid #e2e8f0;border-radius:12px;padding:16px;background:#f8fafc;font-family:system-ui,-apple-system,sans-serif;max-width:460px;">
    <div style="font-weight:700;font-size:15px;margin-bottom:10px;color:#0f172a;">{$title}</div>
    <input type="hidden" name="fanzly_otp_verified_phone" class="fanzly-verified-phone" value="">
    <input type="hidden" name="fanzly_otp_token" class="fanzly-verified-token" value="">
    <input type="hidden" name="fanzly_otp_context" value="{$context}">
    <div style="display:flex;gap:8px;margin-bottom:10px;">
        <input type="tel" class="fanzly-phone-input" placeholder="{$defaultCode}1000000000" style="flex:1;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;">
        <button type="button" class="fanzly-send-btn" style="padding:9px 14px;background:#10b981;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">{$sendBtn}</button>
    </div>
    <div class="fanzly-code-row" style="display:none;gap:8px;margin-bottom:8px;">
        <input type="text" maxlength="{$length}" class="fanzly-code-input" placeholder="{$codeLabel}" style="flex:1;padding:9px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px;letter-spacing:2px;">
        <button type="button" class="fanzly-verify-btn" style="padding:9px 14px;background:#4f46e5;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">{$verifyBtn}</button>
    </div>
    <div class="fanzly-status-msg" style="font-size:13px;color:#475569;"></div>
</div>
<script>
(function(){
    var root = document.getElementById('{$widgetId}');
    if(!root) return;
    var phoneInput = root.querySelector('.fanzly-phone-input');
    var codeRow = root.querySelector('.fanzly-code-row');
    var codeInput = root.querySelector('.fanzly-code-input');
    var statusEl = root.querySelector('.fanzly-status-msg');
    var verifiedPhone = root.querySelector('.fanzly-verified-phone');
    var verifiedToken = root.querySelector('.fanzly-verified-token');
    var headers = {'Content-Type':'application/json','Accept':'application/json'};
    if('{$csrf}') headers['X-CSRF-TOKEN'] = '{$csrf}';
    root.querySelector('.fanzly-send-btn').addEventListener('click', function(){
        var phone = phoneInput.value.trim();
        if(!phone) return;
        fetch('{$sendEndpoint}', {method:'POST', headers:headers, body:JSON.stringify({phone:phone, context:'{$context}'})})
            .then(function(r){return r.json();})
            .then(function(d){
                if(d.success){
                    codeRow.style.display = 'flex';
                    statusEl.style.color = '#059669';
                    statusEl.textContent = d.message || 'OTP sent';
                } else {
                    statusEl.style.color = '#dc2626';
                    statusEl.textContent = d.message || 'Error';
                }
            }).catch(function(e){ statusEl.style.color='#dc2626'; statusEl.textContent=e.message; });
    });
    root.querySelector('.fanzly-verify-btn').addEventListener('click', function(){
        var phone = phoneInput.value.trim();
        var code = codeInput.value.trim();
        fetch('{$verifyEndpoint}', {method:'POST', headers:headers, body:JSON.stringify({phone:phone, code:code, context:'{$context}'})})
            .then(function(r){return r.json();})
            .then(function(d){
                if(d.success){
                    verifiedPhone.value = d.phone || phone;
                    verifiedToken.value = d.verification_token || '';
                    statusEl.style.color = '#059669';
                    statusEl.textContent = d.message || '{$verifiedText}';
                    root.dispatchEvent(new CustomEvent('fanzly:otp-verified', {bubbles:true, detail:d}));
                } else {
                    statusEl.style.color = '#dc2626';
                    statusEl.textContent = d.message || 'Invalid code';
                }
            }).catch(function(e){ statusEl.style.color='#dc2626'; statusEl.textContent=e.message; });
    });
})();
</script>
HTML;
    }
}

