@php
    $widgetId = 'fanzly-widget-' . \Illuminate\Support\Str::random(8);
    $isRtl = app()->getLocale() === 'ar';
    $isPreview = !empty($preview);
@endphp

<div id="{{ $widgetId }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}"
     class="fanzly-otp-widget rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-5 shadow-sm max-w-md w-full">
    <div class="flex items-center justify-between gap-2 mb-3">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
            </span>
            <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ __('fanzly::fanzly.widget_title') }}</span>
        </div>
        <span class="fanzly-badge hidden text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">
            {{ __('fanzly::fanzly.widget_verified_badge') }}
        </span>
    </div>

    <input type="hidden" name="fanzly_otp_verified_phone" class="fanzly-verified-phone" value="">
    <input type="hidden" name="fanzly_otp_token" class="fanzly-verified-token" value="">
    <input type="hidden" name="fanzly_otp_context" value="{{ $context }}">

    <div class="flex gap-2 mb-3">
        <input type="tel"
               dir="ltr"
               class="fanzly-phone-input flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500"
               placeholder="{{ __('fanzly::fanzly.widget_phone_placeholder') }}"
               value="{{ $defaultCountryCode }}">
        <button type="button"
                class="fanzly-send-btn px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition cursor-pointer shrink-0">
            {{ __('fanzly::fanzly.widget_send_btn') }}
        </button>
    </div>

    <div class="fanzly-code-row hidden flex gap-2 mb-2">
        <input type="text"
               dir="ltr"
               maxlength="{{ $length }}"
               class="fanzly-code-input flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm tracking-widest font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500"
               placeholder="{{ __('fanzly::fanzly.widget_code_placeholder') }}">
        <button type="button"
                class="fanzly-verify-btn px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition cursor-pointer shrink-0">
            {{ __('fanzly::fanzly.widget_verify_btn') }}
        </button>
    </div>

    <p class="fanzly-status-msg text-xs text-slate-500 min-h-[1rem]"></p>
</div>

<script>
(function () {
    const root = document.getElementById(@json($widgetId));
    if (!root) return;

    const phoneInput = root.querySelector('.fanzly-phone-input');
    const sendBtn = root.querySelector('.fanzly-send-btn');
    const codeRow = root.querySelector('.fanzly-code-row');
    const codeInput = root.querySelector('.fanzly-code-input');
    const verifyBtn = root.querySelector('.fanzly-verify-btn');
    const statusMsg = root.querySelector('.fanzly-status-msg');
    const badge = root.querySelector('.fanzly-badge');
    const verifiedPhone = root.querySelector('.fanzly-verified-phone');
    const verifiedToken = root.querySelector('.fanzly-verified-token');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
    let cooldownTimer = null;

    function setStatus(text, ok) {
        statusMsg.textContent = text;
        statusMsg.className = 'fanzly-status-msg text-xs min-h-[1rem] ' + (ok ? 'text-emerald-600 font-medium' : 'text-rose-600 font-medium');
    }

    function startCooldown(seconds) {
        let remaining = seconds;
        sendBtn.disabled = true;
        sendBtn.classList.add('opacity-60');
        if (cooldownTimer) clearInterval(cooldownTimer);
        cooldownTimer = setInterval(function () {
            remaining--;
            if (remaining <= 0) {
                clearInterval(cooldownTimer);
                sendBtn.disabled = false;
                sendBtn.classList.remove('opacity-60');
                sendBtn.textContent = @json(__('fanzly::fanzly.widget_resend_btn'));
            } else {
                sendBtn.textContent = remaining + 's';
            }
        }, 1000);
    }

    sendBtn.addEventListener('click', async function () {
        const phone = phoneInput.value.trim();
        if (!phone) return;
        sendBtn.disabled = true;
        try {
            const res = await fetch(@json($sendEndpoint), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    phone: phone,
                    context: @json($context),
                    preview: @json($isPreview)
                })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                codeRow.classList.remove('hidden');
                setStatus(data.message, true);
                startCooldown({{ (int) $cooldown }});
            } else {
                sendBtn.disabled = false;
                setStatus(data.message || 'Error', false);
            }
        } catch (err) {
            sendBtn.disabled = false;
            setStatus(err.message, false);
        }
    });

    verifyBtn.addEventListener('click', async function () {
        const phone = phoneInput.value.trim();
        const code = codeInput.value.trim();
        if (!phone || !code) return;
        verifyBtn.disabled = true;
        try {
            const res = await fetch(@json($verifyEndpoint), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    phone: phone,
                    code: code,
                    context: @json($context),
                    preview: @json($isPreview)
                })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                verifiedPhone.value = data.phone || phone;
                verifiedToken.value = data.verification_token || '';
                badge.classList.remove('hidden');
                setStatus(data.message, true);
                root.dispatchEvent(new CustomEvent('fanzly:otp-verified', { bubbles: true, detail: data }));
            } else {
                setStatus(data.message || 'Invalid code', false);
            }
        } catch (err) {
            setStatus(err.message, false);
        } finally {
            verifyBtn.disabled = false;
        }
    });
})();
</script>

