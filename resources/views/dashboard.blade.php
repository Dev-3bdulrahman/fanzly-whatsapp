<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('fanzly::fanzly.brand_title') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Tajawal', 'Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        };
    </script>
    <style>
        body { font-family: 'Tajawal', 'Inter', system-ui, sans-serif; }
        .fanzly-toast { animation: fanzlySlideIn 0.25s ease-out; }
        @keyframes fanzlySlideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
    <script>
        (function () {
            try {
                if (localStorage.getItem('fanzly_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="bg-slate-50 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen antialiased">

    {{-- Toast Container --}}
    <div id="fanzly-toast-container" class="fixed top-4 {{ $isRtl ? 'left-4' : 'right-4' }} z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none"></div>

    {{-- Top Sticky Header with True Tabs --}}
    <header class="sticky top-0 z-40 backdrop-blur-md bg-white/90 dark:bg-slate-900/90 border-b border-slate-200 dark:border-slate-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-emerald-500 via-teal-500 to-indigo-600 flex items-center justify-center text-white shadow-lg shadow-emerald-500/20">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-lg sm:text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                        {{ __('fanzly::fanzly.brand_title') }}
                    </h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('fanzly::fanzly.brand_subtitle') }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                {{-- Language Switcher --}}
                <div class="inline-flex rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 p-1">
                    <a href="{{ route('fanzly.locale', 'ar') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $locale === 'ar' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' }}">
                        {{ __('fanzly::fanzly.arabic') }}
                    </a>
                    <a href="{{ route('fanzly.locale', 'en') }}"
                       class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $locale === 'en' ? 'bg-white dark:bg-slate-900 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900' }}">
                        {{ __('fanzly::fanzly.english') }}
                    </a>
                </div>

                {{-- Theme Toggle --}}
                <button type="button" id="toggle-theme-btn"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <span class="hidden sm:inline" id="theme-label">{{ __('fanzly::fanzly.dark_mode') }}</span>
                </button>
            </div>
        </div>

        {{-- Interactive Single-Page Tabs --}}
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-3 flex items-center gap-2 overflow-x-auto text-xs font-bold" role="tablist">
            <button type="button" data-tab-btn="diagnostics" class="tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer bg-indigo-600 text-white shadow-sm">{{ __('fanzly::fanzly.nav_overview') }}</button>
            <button type="button" data-tab-btn="options" class="tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700">{{ __('fanzly::fanzly.nav_options') }}</button>
            <button type="button" data-tab-btn="otp" class="tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700">{{ __('fanzly::fanzly.nav_otp') }}</button>
            <button type="button" data-tab-btn="whatsapp" class="tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700">{{ __('fanzly::fanzly.nav_whatsapp') }}</button>
            <button type="button" data-tab-btn="campaigns" class="tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700">{{ __('fanzly::fanzly.nav_campaigns') }}</button>
            <button type="button" data-tab-btn="logs" class="tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700">{{ __('fanzly::fanzly.nav_logs') }}</button>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 space-y-6">

        {{-- Compact Stats Strip --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('fanzly::fanzly.stat_otp_total') }}</p>
                <p id="stat-total-otp" class="mt-1.5 text-2xl font-extrabold text-indigo-600 dark:text-indigo-400">{{ $stats['total_otp'] }}</p>
            </div>
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('fanzly::fanzly.stat_wa_total') }}</p>
                <p id="stat-total-wa" class="mt-1.5 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $stats['total_whatsapp'] }}</p>
            </div>
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('fanzly::fanzly.stat_campaigns_total') }}</p>
                <p id="stat-total-campaigns" class="mt-1.5 text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ $stats['total_campaigns'] }}</p>
            </div>
            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('fanzly::fanzly.stat_success_total') }}</p>
                <p id="stat-total-success" class="mt-1.5 text-2xl font-extrabold text-teal-600 dark:text-teal-400">{{ $stats['total_success'] }}</p>
            </div>
        </section>

        {{-- TAB 1: Overview, Connection & WhatsApp Number Verification --}}
        <section data-tab-panel="diagnostics" class="tab-panel rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-6 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.diagnostics_title') }}</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('fanzly::fanzly.diagnostics_desc') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span id="badge-connection" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                        <span>{{ __('fanzly::fanzly.status_idle') }}</span>
                    </span>
                    <span id="badge-whatsapp" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                        <span>{{ __('fanzly::fanzly.status_idle') }}</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-6">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.base_url') }}</label>
                    <input type="url" id="cfg-base-url" dir="ltr" value="{{ $settings['base_url'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.api_token') }}</label>
                    <div class="flex gap-2">
                        <input type="password" id="cfg-api-token" dir="ltr" value="{{ $settings['api_token'] }}"
                               placeholder="{{ __('fanzly::fanzly.api_token_placeholder') }}"
                               class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <button type="button" id="toggle-token-btn"
                                class="px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                            {{ __('fanzly::fanzly.show') }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-5 items-end">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.test_phone_label') }}</label>
                    <input type="tel" id="cfg-test-phone" dir="ltr" value="{{ $settings['default_test_phone'] }}"
                           placeholder="+201000000000"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ __('fanzly::fanzly.test_phone_hint') }}</p>
                </div>

                <div class="md:col-span-2 flex flex-wrap gap-3">
                    <button type="button" id="btn-check-connection"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                        <span>{{ __('fanzly::fanzly.btn_check_connection') }}</span>
                    </button>

                    <button type="button" id="btn-check-whatsapp"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ __('fanzly::fanzly.btn_check_whatsapp') }}</span>
                    </button>

                    <button type="button" id="btn-save-settings-top"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 dark:hover:bg-slate-600 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        <span>{{ __('fanzly::fanzly.save') }}</span>
                    </button>
                </div>
            </div>

            {{-- Human-Readable Diagnostics Result Card --}}
            <div id="diagnostics-output" class="hidden mt-6"></div>
        </section>

        {{-- TAB 2: Package Options & Registration Shortcodes --}}
        <section data-tab-panel="options" class="tab-panel hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.settings_title') }}</h2>
                    <p class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold mt-1">{{ __('fanzly::fanzly.sender_account_note') }}</p>
                </div>
                <button type="button" id="btn-save-settings"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                    {{ __('fanzly::fanzly.save') }}
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-6">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.default_country_code') }}</label>
                    <input type="text" id="cfg-country-code" dir="ltr" value="{{ $settings['default_country_code'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.otp_length') }}</label>
                    <select id="cfg-otp-length"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        @foreach([4, 5, 6, 8] as $len)
                            <option value="{{ $len }}" @selected((int)$settings['otp_length'] === $len)>{{ $len }} {{ __('fanzly::fanzly.digits_unit') }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.otp_resend_cooldown') }}</label>
                    <input type="number" id="cfg-otp-cooldown" min="10" max="600" value="{{ $settings['otp_resend_cooldown'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.campaign_delay_ms') }}</label>
                    <input type="number" id="cfg-campaign-delay" min="0" max="10000" value="{{ $settings['campaign_delay_ms'] }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="md:col-span-2 flex flex-wrap items-center gap-6 pt-2">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" id="cfg-otp-numeric" @checked($settings['otp_numeric'])
                               class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('fanzly::fanzly.otp_numeric') }}</span>
                    </label>
                    <label class="inline-flex items-center gap-2.5 cursor-pointer">
                        <input type="checkbox" id="cfg-campaign-queue" @checked($settings['campaign_use_queue'])
                               class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('fanzly::fanzly.campaign_use_queue') }}</span>
                    </label>
                </div>
            </div>

            {{-- OTP Triggers & Clean Shortcodes --}}
            <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white mb-4">{{ __('fanzly::fanzly.shortcodes_section_title') }}</h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    {{-- Registration OTP Checkbox --}}
                    <label class="flex items-start gap-3 p-4 rounded-2xl border-2 transition cursor-pointer {{ $settings['otp_on_registration'] ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-slate-700' }}" id="card-chk-register">
                        <input type="checkbox" id="cfg-otp-registration" @checked($settings['otp_on_registration'])
                               class="mt-1 w-5 h-5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.otp_on_registration') }}</div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('fanzly::fanzly.otp_on_registration_desc') }}</p>
                        </div>
                    </label>

                    {{-- Login OTP Checkbox --}}
                    <label class="flex items-start gap-3 p-4 rounded-2xl border-2 transition cursor-pointer {{ $settings['otp_on_login'] ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/20' : 'border-slate-200 dark:border-slate-700' }}" id="card-chk-login">
                        <input type="checkbox" id="cfg-otp-login" @checked($settings['otp_on_login'])
                               class="mt-1 w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.otp_on_login') }}</div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('fanzly::fanzly.otp_on_login_desc') }}</p>
                        </div>
                    </label>

                    {{-- Reset Password OTP Checkbox --}}
                    <label class="flex items-start gap-3 p-4 rounded-2xl border-2 transition cursor-pointer {{ $settings['otp_on_reset'] ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/20' : 'border-slate-200 dark:border-slate-700' }}" id="card-chk-reset">
                        <input type="checkbox" id="cfg-otp-reset" @checked($settings['otp_on_reset'])
                               class="mt-1 w-5 h-5 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.otp_on_reset') }}</div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('fanzly::fanzly.otp_on_reset_desc') }}</p>
                        </div>
                    </label>
                </div>

                {{-- Clean Shortcode Reveal Panel (Registration) --}}
                <div id="panel-shortcode-register" class="{{ $settings['otp_on_registration'] ? '' : 'hidden' }} mt-5 rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/60 dark:bg-emerald-950/20 p-5">
                    <div class="flex flex-col lg:flex-row gap-6 items-start">
                        <div class="flex-1 space-y-4">
                            <div class="flex items-center gap-2 text-emerald-700 dark:text-emerald-300 font-extrabold text-sm">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                </svg>
                                <span>{{ __('fanzly::fanzly.shortcode_ready_title') }}</span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">{{ __('fanzly::fanzly.shortcode_hint') }}</p>

                            <div class="rounded-xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-slate-700 p-4">
                                <div class="text-[11px] font-bold text-slate-500 mb-2">{{ __('fanzly::fanzly.shortcode_label') }}</div>
                                <div class="flex items-center justify-between gap-3">
                                    <code dir="ltr" class="text-sm font-mono font-bold text-emerald-700 dark:text-emerald-400 select-all">[fanzly_register_otp]</code>
                                    <button type="button" data-copy="[fanzly_register_otp]" class="copy-btn px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 cursor-pointer transition">{{ __('fanzly::fanzly.copy') }}</button>
                                </div>
                            </div>
                        </div>

                        <div class="lg:w-[400px] w-full shrink-0">
                            <div class="text-xs font-bold text-slate-600 dark:text-slate-300 mb-2">{{ __('fanzly::fanzly.preview_widget_title') }}</div>
                            @include('fanzly::shortcodes.otp-widget', [
                                'context' => 'registration',
                                'length' => (int) $settings['otp_length'],
                                'cooldown' => (int) $settings['otp_resend_cooldown'],
                                'defaultCountryCode' => (string) $settings['default_country_code'],
                                'sendEndpoint' => route('fanzly.widget.send-otp'),
                                'verifyEndpoint' => route('fanzly.widget.verify-otp'),
                                'preview' => true,
                            ])
                        </div>
                    </div>
                </div>

                {{-- Login & Reset Shortcodes --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                    <div id="panel-shortcode-login" class="{{ $settings['otp_on_login'] ? '' : 'hidden' }} rounded-2xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50/50 dark:bg-indigo-950/20 p-4">
                        <div class="text-xs font-extrabold text-indigo-700 dark:text-indigo-300 mb-2">{{ __('fanzly::fanzly.shortcode_login_title') }}</div>
                        <div class="flex items-center justify-between gap-2 bg-white dark:bg-slate-900 rounded-xl p-3 border border-indigo-200 dark:border-slate-700">
                            <code dir="ltr" class="text-xs font-mono font-bold text-indigo-600 dark:text-indigo-400 select-all">[fanzly_login_otp]</code>
                            <button type="button" data-copy="[fanzly_login_otp]" class="copy-btn px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-bold cursor-pointer hover:bg-indigo-700">{{ __('fanzly::fanzly.copy') }}</button>
                        </div>
                    </div>

                    <div id="panel-shortcode-reset" class="{{ $settings['otp_on_reset'] ? '' : 'hidden' }} rounded-2xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/20 p-4">
                        <div class="text-xs font-extrabold text-amber-700 dark:text-amber-300 mb-2">{{ __('fanzly::fanzly.shortcode_reset_title') }}</div>
                        <div class="flex items-center justify-between gap-2 bg-white dark:bg-slate-900 rounded-xl p-3 border border-amber-200 dark:border-slate-700">
                            <code dir="ltr" class="text-xs font-mono font-bold text-amber-600 dark:text-amber-400 select-all">[fanzly_reset_otp]</code>
                            <button type="button" data-copy="[fanzly_reset_otp]" class="copy-btn px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-bold cursor-pointer hover:bg-amber-700">{{ __('fanzly::fanzly.copy') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 3: Send & Verify OTP --}}
        <section data-tab-panel="otp" class="tab-panel hidden grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Send OTP --}}
            <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white mb-4">{{ __('fanzly::fanzly.otp_send_title') }}</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.phone_label') }}</label>
                        <input type="tel" id="otp-send-phone" dir="ltr" value="{{ $settings['default_test_phone'] }}"
                               placeholder="{{ __('fanzly::fanzly.phone_placeholder') }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.otp_length') }}</label>
                            <select id="otp-send-length" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                                @foreach([4, 5, 6, 8] as $len)
                                    <option value="{{ $len }}" @selected((int)$settings['otp_length'] === $len)>{{ $len }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 pt-5 cursor-pointer">
                            <input type="checkbox" id="otp-send-numeric" @checked($settings['otp_numeric'])
                                   class="w-4 h-4 rounded border-slate-300 text-indigo-600">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('fanzly::fanzly.otp_numeric') }}</span>
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        <button type="button" id="btn-send-otp"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                            {{ __('fanzly::fanzly.btn_send_otp') }}
                        </button>
                        <button type="button" id="btn-check-otp-status" disabled
                                class="hidden px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                            {{ __('fanzly::fanzly.btn_check_status') }}
                        </button>
                    </div>

                    <div id="otp-send-result" class="hidden"></div>
                </div>
            </div>

            {{-- Verify OTP --}}
            <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white mb-4">{{ __('fanzly::fanzly.otp_verify_title') }}</h2>
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.phone_label') }}</label>
                        <input type="tel" id="otp-verify-phone" dir="ltr" value="{{ $settings['default_test_phone'] }}"
                               placeholder="{{ __('fanzly::fanzly.phone_placeholder') }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.otp_code_label') }}</label>
                        <input type="text" id="otp-verify-code" dir="ltr"
                               placeholder="{{ __('fanzly::fanzly.otp_code_placeholder') }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono tracking-widest focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <button type="button" id="btn-verify-otp"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                        {{ __('fanzly::fanzly.btn_verify_otp') }}
                    </button>

                    <div id="otp-verify-result" class="hidden"></div>
                </div>
            </div>
        </section>

        {{-- TAB 4: Direct WhatsApp Messaging --}}
        <section data-tab-panel="whatsapp" class="tab-panel hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.wa_send_title') }}</h2>
                <span class="px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold">{{ __('fanzly::fanzly.sender_account_note') }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.phone_label') }}</label>
                    <input type="tel" id="wa-phone" dir="ltr" value="{{ $settings['default_test_phone'] }}"
                           placeholder="{{ __('fanzly::fanzly.phone_placeholder') }}"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
                <div class="flex items-end gap-2 flex-wrap">
                    <span class="text-xs font-bold text-slate-500 pb-2">{{ __('fanzly::fanzly.wa_quick_templates') }}</span>
                    <button type="button" data-wa-tpl="{{ __('fanzly::fanzly.wa_tpl_welcome_text') }}" class="wa-tpl-btn px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer">{{ __('fanzly::fanzly.wa_tpl_welcome') }}</button>
                    <button type="button" data-wa-tpl="{{ __('fanzly::fanzly.wa_tpl_order_text') }}" class="wa-tpl-btn px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer">{{ __('fanzly::fanzly.wa_tpl_order') }}</button>
                    <button type="button" data-wa-tpl="{{ __('fanzly::fanzly.wa_tpl_reminder_text') }}" class="wa-tpl-btn px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer">{{ __('fanzly::fanzly.wa_tpl_reminder') }}</button>
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.wa_message_label') }}</label>
                <textarea id="wa-message" rows="4" placeholder="{{ __('fanzly::fanzly.wa_message_placeholder') }}"
                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none"></textarea>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
                <button type="button" id="btn-send-wa"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                    {{ __('fanzly::fanzly.btn_send_whatsapp') }}
                </button>
                <button type="button" id="btn-check-wa-status" disabled
                        class="hidden px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    {{ __('fanzly::fanzly.btn_check_status') }}
                </button>
            </div>

            <div id="wa-send-result" class="hidden mt-5"></div>
        </section>

        {{-- TAB 5: WhatsApp Broadcast Campaigns --}}
        <section data-tab-panel="campaigns" class="tab-panel hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.campaign_title') }}</h2>
                <span class="px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold">{{ __('fanzly::fanzly.sender_account_note') }}</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.campaign_name') }}</label>
                        <input type="text" id="cmp-name" placeholder="{{ __('fanzly::fanzly.campaign_name_placeholder') }}"
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.campaign_recipients') }}</label>
                        <textarea id="cmp-recipients" rows="4" dir="ltr" placeholder="{{ __('fanzly::fanzly.campaign_recipients_placeholder') }}"
                                  class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm font-mono"></textarea>
                        <div class="mt-2 flex items-center gap-3">
                            <label class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 cursor-pointer hover:underline">
                                {{ __('fanzly::fanzly.campaign_import_file') }}
                                <input type="file" id="cmp-file" accept=".csv,.txt" class="hidden">
                            </label>
                            <span id="cmp-file-name" class="text-xs text-slate-500"></span>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                            <label class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('fanzly::fanzly.campaign_template') }}</label>
                            <div class="flex items-center gap-1.5 text-[11px]">
                                <span class="text-slate-500">{{ __('fanzly::fanzly.campaign_variables_hint') }}</span>
                                <button type="button" data-var="{name}" class="cmp-var-btn px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-300 font-mono font-bold cursor-pointer">{name}</button>
                                <button type="button" data-var="{phone}" class="cmp-var-btn px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-300 font-mono font-bold cursor-pointer">{phone}</button>
                            </div>
                        </div>
                        <textarea id="cmp-template" rows="4" placeholder="{{ __('fanzly::fanzly.campaign_template_placeholder') }}"
                                  class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">{{ __('fanzly::fanzly.campaign_delay_ms') }}</label>
                            <input type="number" id="cmp-delay" min="0" max="10000" value="{{ $settings['campaign_delay_ms'] }}"
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm">
                        </div>
                        <label class="inline-flex items-center gap-2 pt-5 cursor-pointer">
                            <input type="checkbox" id="cmp-use-queue" @checked($settings['campaign_use_queue'])
                                   class="w-4 h-4 rounded border-slate-300 text-indigo-600">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ __('fanzly::fanzly.campaign_use_queue') }}</span>
                        </label>
                    </div>

                    <button type="button" id="btn-launch-campaign"
                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-emerald-600 hover:opacity-95 text-white text-sm font-extrabold shadow-md transition cursor-pointer">
                        {{ __('fanzly::fanzly.btn_launch_campaign') }}
                    </button>
                </div>
            </div>

            <div id="cmp-result" class="hidden mt-5"></div>

            {{-- Campaigns History Table --}}
            <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mb-3">{{ __('fanzly::fanzly.campaigns_history') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-start">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500">
                                <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.campaign_name') }}</th>
                                <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.campaign_total') }}</th>
                                <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.campaign_sent') }}</th>
                                <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.campaign_failed') }}</th>
                                <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.campaign_status') }}</th>
                                <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_time') }}</th>
                            </tr>
                        </thead>
                        <tbody id="campaigns-tbody" class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($campaigns as $cmp)
                                <tr>
                                    <td class="py-2.5 px-3 font-bold">{{ $cmp['name'] }}</td>
                                    <td class="py-2.5 px-3">{{ $cmp['total_recipients'] }}</td>
                                    <td class="py-2.5 px-3 text-emerald-600 font-bold">{{ $cmp['sent_count'] }}</td>
                                    <td class="py-2.5 px-3 text-rose-600 font-bold">{{ $cmp['failed_count'] }}</td>
                                    <td class="py-2.5 px-3"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 font-bold">{{ __('fanzly::fanzly.status_map.' . $cmp['status']) !== 'fanzly::fanzly.status_map.' . $cmp['status'] ? __('fanzly::fanzly.status_map.' . $cmp['status']) : $cmp['status'] }}</span></td>
                                    <td class="py-2.5 px-3 text-slate-500" dir="ltr">{{ $cmp['created_at'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-4 text-center text-slate-400">{{ __('fanzly::fanzly.no_campaigns') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- TAB 6: Clean Human-Readable Activity Logs --}}
        <section data-tab-panel="logs" class="tab-panel hidden rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-sm">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">{{ __('fanzly::fanzly.logs_title') }}</h2>
                <button type="button" id="btn-refresh-logs"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer">
                    {{ __('fanzly::fanzly.refresh') }}
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 dark:border-slate-800 text-slate-500">
                            <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_type') }}</th>
                            <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_phone') }}</th>
                            <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_message_id') }}</th>
                            <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_status') }}</th>
                            <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_latency') }}</th>
                            <th class="py-2.5 px-3 text-start">{{ __('fanzly::fanzly.log_time') }}</th>
                        </tr>
                    </thead>
                    <tbody id="logs-tbody" class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($logs as $log)
                            <tr>
                                <td class="py-2.5 px-3 font-bold">{{ __('fanzly::fanzly.type_map.' . $log['type']) !== 'fanzly::fanzly.type_map.' . $log['type'] ? __('fanzly::fanzly.type_map.' . $log['type']) : $log['type'] }}</td>
                                <td class="py-2.5 px-3 font-mono" dir="ltr">{{ $log['phone'] ?? '-' }}</td>
                                <td class="py-2.5 px-3 font-mono truncate max-w-[160px]" dir="ltr" title="{{ $log['message_id'] ?? '' }}">{{ $log['message_id'] ?? '-' }}</td>
                                <td class="py-2.5 px-3"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 font-bold">{{ __('fanzly::fanzly.status_map.' . $log['status']) !== 'fanzly::fanzly.status_map.' . $log['status'] ? __('fanzly::fanzly.status_map.' . $log['status']) : $log['status'] }}</span></td>
                                <td class="py-2.5 px-3 font-mono" dir="ltr">{{ $log['latency_ms'] }} {{ __('fanzly::fanzly.ms') }}</td>
                                <td class="py-2.5 px-3 text-slate-500" dir="ltr">{{ $log['created_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">{{ __('fanzly::fanzly.no_logs') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </main>

    <script>
    (function () {
        const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const routes = {
            saveSettings: @json(route('fanzly.settings.save')),
            checkConnection: @json(route('fanzly.connection.check')),
            checkWhatsApp: @json(route('fanzly.whatsapp.check')),
            sendOtp: @json(route('fanzly.otp.send')),
            verifyOtp: @json(route('fanzly.otp.verify')),
            otpStatus: @json(route('fanzly.otp.status', ['messageId' => '__ID__'])),
            sendWa: @json(route('fanzly.whatsapp.send')),
            waStatus: @json(route('fanzly.whatsapp.status', ['messageId' => '__ID__'])),
            launchCampaign: @json(route('fanzly.campaigns.launch')),
            logs: @json(route('fanzly.logs')),
        };

        const i18n = {
            copied: @json(__('fanzly::fanzly.copied')),
            show: @json(__('fanzly::fanzly.show')),
            hide: @json(__('fanzly::fanzly.hide')),
            connected: @json(__('fanzly::fanzly.status_connected')),
            disconnected: @json(__('fanzly::fanzly.status_disconnected')),
            waActive: @json(__('fanzly::fanzly.status_wa_active')),
            waInactive: @json(__('fanzly::fanzly.status_wa_inactive')),
            noLogs: @json(__('fanzly::fanzly.no_logs')),
            noCampaigns: @json(__('fanzly::fanzly.no_campaigns')),
            darkMode: @json(__('fanzly::fanzly.dark_mode')),
            lightMode: @json(__('fanzly::fanzly.light_mode')),
            ms: @json(__('fanzly::fanzly.ms')),
            resultPhone: @json(__('fanzly::fanzly.result_phone')),
            resultStatus: @json(__('fanzly::fanzly.result_status')),
            resultReference: @json(__('fanzly::fanzly.result_reference')),
            resultLatency: @json(__('fanzly::fanzly.result_latency')),
            resultSentAt: @json(__('fanzly::fanzly.result_sent_at')),
            resultDeliveredAt: @json(__('fanzly::fanzly.result_delivered_at')),
            cmpTotal: @json(__('fanzly::fanzly.campaign_total')),
            cmpSent: @json(__('fanzly::fanzly.campaign_sent')),
            cmpFailed: @json(__('fanzly::fanzly.campaign_failed')),
            statusMap: @json(__('fanzly::fanzly.status_map')),
            typeMap: @json(__('fanzly::fanzly.type_map')),
        };

        let lastOtpMessageId = null;
        let lastWaMessageId = null;

        function esc(value) {
            const div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        }

        function labelStatus(code) {
            return i18n.statusMap[code] || code || '-';
        }

        function labelType(code) {
            return i18n.typeMap[code] || code || '-';
        }

        function renderFriendlyResult(containerId, ok, title, details = []) {
            const el = document.getElementById(containerId);
            if (!el) return;

            const boxCls = ok
                ? 'rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/70 dark:bg-emerald-950/30 p-4'
                : 'rounded-2xl border border-rose-200 dark:border-rose-800/60 bg-rose-50/70 dark:bg-rose-950/30 p-4';
            const titleCls = ok
                ? 'text-sm font-extrabold text-emerald-800 dark:text-emerald-200 flex items-center gap-2'
                : 'text-sm font-extrabold text-rose-800 dark:text-rose-200 flex items-center gap-2';
            const icon = ok
                ? '<span class="inline-flex w-6 h-6 rounded-full bg-emerald-600 text-white items-center justify-center text-xs">✓</span>'
                : '<span class="inline-flex w-6 h-6 rounded-full bg-rose-600 text-white items-center justify-center text-xs">!</span>';

            const rowsHtml = details
                .filter(item => item && item.value !== null && item.value !== undefined && item.value !== '')
                .map(item => `
                    <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-700 px-3 py-2">
                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">${esc(item.label)}</div>
                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100 mt-0.5 break-all" ${item.ltr ? 'dir="ltr"' : ''}>${esc(item.value)}</div>
                    </div>
                `).join('');

            el.className = boxCls;
            el.innerHTML = `
                <div class="${titleCls}">${icon}<span>${esc(title)}</span></div>
                ${rowsHtml ? `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mt-3">${rowsHtml}</div>` : ''}
            `;
        }

        // Tabs Management
        function activateTab(tabName) {
            document.querySelectorAll('.tab-panel').forEach(panel => {
                panel.classList.toggle('hidden', panel.dataset.tabPanel !== tabName);
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                const active = btn.dataset.tabBtn === tabName;
                btn.className = 'tab-btn shrink-0 px-4 py-2 rounded-xl transition cursor-pointer ' + (active
                    ? 'bg-indigo-600 text-white shadow-sm'
                    : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700');
            });
            try {
                history.replaceState(null, '', '#tab-' + tabName);
            } catch (e) {}
        }

        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => activateTab(btn.dataset.tabBtn));
        });

        const initialHash = window.location.hash.replace('#tab-', '');
        if (initialHash && document.querySelector(`.tab-panel[data-tab-panel="${initialHash}"]`)) {
            activateTab(initialHash);
        }

        function toast(message, ok = true) {
            const container = document.getElementById('fanzly-toast-container');
            const el = document.createElement('div');
            el.className = 'fanzly-toast pointer-events-auto rounded-2xl px-4 py-3 text-xs font-bold shadow-lg border ' +
                (ok ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-rose-600 text-white border-rose-500');
            el.textContent = message;
            container.appendChild(el);
            setTimeout(() => el.remove(), 4200);
        }

        async function postJson(url, payload) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            return { ok: res.ok, status: res.status, data };
        }

        function setBadge(id, ok, text) {
            const el = document.getElementById(id);
            if (!el) return;
            el.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold ' +
                (ok ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                    : 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300');
            el.innerHTML = `<span class="w-2 h-2 rounded-full ${ok ? 'bg-emerald-500' : 'bg-rose-500'}"></span><span>${esc(text)}</span>`;
        }

        function updateStatsAndTables(payload) {
            if (payload.stats) {
                document.getElementById('stat-total-otp').textContent = payload.stats.total_otp ?? 0;
                document.getElementById('stat-total-wa').textContent = payload.stats.total_whatsapp ?? 0;
                document.getElementById('stat-total-campaigns').textContent = payload.stats.total_campaigns ?? 0;
                document.getElementById('stat-total-success').textContent = payload.stats.total_success ?? 0;
            }
            if (Array.isArray(payload.logs)) {
                const tbody = document.getElementById('logs-tbody');
                tbody.innerHTML = payload.logs.length === 0
                    ? `<tr><td colspan="6" class="py-6 text-center text-slate-400">${esc(i18n.noLogs)}</td></tr>`
                    : payload.logs.map(l => `
                        <tr>
                            <td class="py-2.5 px-3 font-bold">${esc(labelType(l.type))}</td>
                            <td class="py-2.5 px-3 font-mono" dir="ltr">${esc(l.phone ?? '-')}</td>
                            <td class="py-2.5 px-3 font-mono truncate max-w-[160px]" dir="ltr" title="${esc(l.message_id ?? '')}">${esc(l.message_id ?? '-')}</td>
                            <td class="py-2.5 px-3"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 font-bold">${esc(labelStatus(l.status))}</span></td>
                            <td class="py-2.5 px-3 font-mono" dir="ltr">${esc(l.latency_ms)} ${esc(i18n.ms)}</td>
                            <td class="py-2.5 px-3 text-slate-500" dir="ltr">${esc(l.created_at)}</td>
                        </tr>`).join('');
            }
            if (Array.isArray(payload.campaigns)) {
                const tbody = document.getElementById('campaigns-tbody');
                tbody.innerHTML = payload.campaigns.length === 0
                    ? `<tr><td colspan="6" class="py-4 text-center text-slate-400">${esc(i18n.noCampaigns)}</td></tr>`
                    : payload.campaigns.map(c => `
                        <tr>
                            <td class="py-2.5 px-3 font-bold">${esc(c.name)}</td>
                            <td class="py-2.5 px-3">${esc(c.total_recipients)}</td>
                            <td class="py-2.5 px-3 text-emerald-600 font-bold">${esc(c.sent_count)}</td>
                            <td class="py-2.5 px-3 text-rose-600 font-bold">${esc(c.failed_count)}</td>
                            <td class="py-2.5 px-3"><span class="px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 font-bold">${esc(labelStatus(c.status))}</span></td>
                            <td class="py-2.5 px-3 text-slate-500" dir="ltr">${esc(c.created_at)}</td>
                        </tr>`).join('');
            }
        }

        // Theme toggle
        document.getElementById('toggle-theme-btn').addEventListener('click', function () {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('fanzly_theme', isDark ? 'dark' : 'light');
            document.getElementById('theme-label').textContent = isDark ? i18n.lightMode : i18n.darkMode;
        });

        // Show/Hide Token
        document.getElementById('toggle-token-btn').addEventListener('click', function () {
            const input = document.getElementById('cfg-api-token');
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            this.textContent = isPass ? i18n.hide : i18n.show;
        });

        // Copy buttons
        document.querySelectorAll('.copy-btn').forEach(btn => {
            btn.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(this.dataset.copy);
                    toast(i18n.copied, true);
                } catch (e) {}
            });
        });

        // Dynamic checkbox -> reveal shortcode panels
        function bindShortcodeToggle(checkboxId, panelId, cardId, activeClasses) {
            const chk = document.getElementById(checkboxId);
            const panel = document.getElementById(panelId);
            const card = document.getElementById(cardId);
            chk.addEventListener('change', function () {
                panel.classList.toggle('hidden', !this.checked);
                activeClasses.forEach(cls => card.classList.toggle(cls, this.checked));
                card.classList.toggle('border-slate-200', !this.checked);
                card.classList.toggle('dark:border-slate-700', !this.checked);
            });
        }
        bindShortcodeToggle('cfg-otp-registration', 'panel-shortcode-register', 'card-chk-register', ['border-emerald-500', 'bg-emerald-50/50', 'dark:bg-emerald-950/20']);
        bindShortcodeToggle('cfg-otp-login', 'panel-shortcode-login', 'card-chk-login', ['border-indigo-500', 'bg-indigo-50/50', 'dark:bg-indigo-950/20']);
        bindShortcodeToggle('cfg-otp-reset', 'panel-shortcode-reset', 'card-chk-reset', ['border-amber-500', 'bg-amber-50/50', 'dark:bg-amber-950/20']);

        // Save Settings
        async function saveSettings() {
            const payload = {
                base_url: document.getElementById('cfg-base-url').value,
                api_token: document.getElementById('cfg-api-token').value,
                default_country_code: document.getElementById('cfg-country-code').value,
                default_test_phone: document.getElementById('cfg-test-phone').value,
                otp_on_registration: document.getElementById('cfg-otp-registration').checked,
                otp_on_login: document.getElementById('cfg-otp-login').checked,
                otp_on_reset: document.getElementById('cfg-otp-reset').checked,
                otp_length: parseInt(document.getElementById('cfg-otp-length').value, 10),
                otp_numeric: document.getElementById('cfg-otp-numeric').checked,
                otp_resend_cooldown: parseInt(document.getElementById('cfg-otp-cooldown').value, 10),
                campaign_delay_ms: parseInt(document.getElementById('cfg-campaign-delay').value, 10),
                campaign_use_queue: document.getElementById('cfg-campaign-queue').checked,
            };
            const { ok, data } = await postJson(routes.saveSettings, payload);
            toast(data.message || 'Done', ok);
        }
        document.getElementById('btn-save-settings').addEventListener('click', saveSettings);
        document.getElementById('btn-save-settings-top').addEventListener('click', saveSettings);

        // Verify Platform Connection
        document.getElementById('btn-check-connection').addEventListener('click', async function () {
            this.disabled = true;
            try {
                const { ok, data } = await postJson(routes.checkConnection, {
                    api_token: document.getElementById('cfg-api-token').value,
                    base_url: document.getElementById('cfg-base-url').value
                });
                setBadge('badge-connection', ok, ok ? `${i18n.connected} (${data.data?.latency_ms ?? 0} ${i18n.ms})` : i18n.disconnected);
                renderFriendlyResult('diagnostics-output', ok, data.message, [
                    { label: i18n.resultStatus, value: ok ? i18n.connected : i18n.disconnected },
                    { label: i18n.resultLatency, value: (data.data?.latency_ms ?? 0) + ' ' + i18n.ms, ltr: true }
                ]);
                toast(data.message, ok);
                updateStatsAndTables(data);
            } finally {
                this.disabled = false;
            }
        });

        // Verify WhatsApp Number Active
        document.getElementById('btn-check-whatsapp').addEventListener('click', async function () {
            this.disabled = true;
            try {
                const { ok, data } = await postJson(routes.checkWhatsApp, {
                    phone: document.getElementById('cfg-test-phone').value
                });
                const st = data.data?.status ?? '';
                setBadge('badge-whatsapp', ok, ok ? `${i18n.waActive} (${labelStatus(st)})` : i18n.waInactive);
                renderFriendlyResult('diagnostics-output', ok, data.message, [
                    { label: i18n.resultPhone, value: data.data?.phone, ltr: true },
                    { label: i18n.resultStatus, value: labelStatus(st) },
                    { label: i18n.resultReference, value: data.data?.message_id, ltr: true },
                    { label: i18n.resultSentAt, value: data.data?.sent_at, ltr: true }
                ]);
                toast(data.message, ok);
                updateStatsAndTables(data);
            } finally {
                this.disabled = false;
            }
        });

        // Send OTP
        document.getElementById('btn-send-otp').addEventListener('click', async function () {
            this.disabled = true;
            try {
                const phone = document.getElementById('otp-send-phone').value;
                const { ok, data } = await postJson(routes.sendOtp, {
                    phone: phone,
                    length: parseInt(document.getElementById('otp-send-length').value, 10),
                    numeric: document.getElementById('otp-send-numeric').checked
                });
                const st = data.data?.status_text ?? data.data?.status ?? '';
                renderFriendlyResult('otp-send-result', ok, data.message, [
                    { label: i18n.resultPhone, value: phone, ltr: true },
                    { label: i18n.resultStatus, value: labelStatus(st) },
                    { label: i18n.resultReference, value: data.data?.message_id, ltr: true }
                ]);
                toast(data.message, ok);
                if (ok && data.data?.message_id) {
                    lastOtpMessageId = data.data.message_id;
                    const statusBtn = document.getElementById('btn-check-otp-status');
                    statusBtn.classList.remove('hidden');
                    statusBtn.disabled = false;
                }
                updateStatsAndTables(data);
            } finally {
                this.disabled = false;
            }
        });

        document.getElementById('btn-check-otp-status').addEventListener('click', async function () {
            if (!lastOtpMessageId) return;
            const url = routes.otpStatus.replace('__ID__', encodeURIComponent(lastOtpMessageId));
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const st = data.data?.status ?? '';
            renderFriendlyResult('otp-send-result', res.ok && st !== 'failed', labelStatus(st), [
                { label: i18n.resultReference, value: lastOtpMessageId, ltr: true },
                { label: i18n.resultStatus, value: labelStatus(st) },
                { label: i18n.resultSentAt, value: data.data?.sent_at, ltr: true },
                { label: i18n.resultDeliveredAt, value: data.data?.delivered_at, ltr: true }
            ]);
            updateStatsAndTables(data);
        });

        // Verify OTP
        document.getElementById('btn-verify-otp').addEventListener('click', async function () {
            this.disabled = true;
            try {
                const phone = document.getElementById('otp-verify-phone').value;
                const { ok, data } = await postJson(routes.verifyOtp, {
                    phone: phone,
                    code: document.getElementById('otp-verify-code').value
                });
                renderFriendlyResult('otp-verify-result', ok, data.message, [
                    { label: i18n.resultPhone, value: phone, ltr: true },
                    { label: i18n.resultStatus, value: ok ? labelStatus('verified') : labelStatus('invalid') }
                ]);
                toast(data.message, ok);
                updateStatsAndTables(data);
            } finally {
                this.disabled = false;
            }
        });

        // Direct WhatsApp Templates & Send
        document.querySelectorAll('.wa-tpl-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.getElementById('wa-message').value = this.dataset.waTpl;
            });
        });

        document.getElementById('btn-send-wa').addEventListener('click', async function () {
            this.disabled = true;
            try {
                const phone = document.getElementById('wa-phone').value;
                const { ok, data } = await postJson(routes.sendWa, {
                    phone: phone,
                    message: document.getElementById('wa-message').value
                });
                const st = data.data?.status_text ?? data.data?.status ?? '';
                renderFriendlyResult('wa-send-result', ok, data.message, [
                    { label: i18n.resultPhone, value: phone, ltr: true },
                    { label: i18n.resultStatus, value: labelStatus(st) },
                    { label: i18n.resultReference, value: data.data?.message_id, ltr: true }
                ]);
                toast(data.message, ok);
                if (ok && data.data?.message_id) {
                    lastWaMessageId = data.data.message_id;
                    const statusBtn = document.getElementById('btn-check-wa-status');
                    statusBtn.classList.remove('hidden');
                    statusBtn.disabled = false;
                }
                updateStatsAndTables(data);
            } finally {
                this.disabled = false;
            }
        });

        document.getElementById('btn-check-wa-status').addEventListener('click', async function () {
            if (!lastWaMessageId) return;
            const url = routes.waStatus.replace('__ID__', encodeURIComponent(lastWaMessageId));
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const st = data.data?.status ?? '';
            renderFriendlyResult('wa-send-result', res.ok && st !== 'failed', labelStatus(st), [
                { label: i18n.resultReference, value: lastWaMessageId, ltr: true },
                { label: i18n.resultStatus, value: labelStatus(st) },
                { label: i18n.resultSentAt, value: data.data?.sent_at, ltr: true },
                { label: i18n.resultDeliveredAt, value: data.data?.delivered_at, ltr: true }
            ]);
            updateStatsAndTables(data);
        });

        // Campaign variable insertion & CSV file label
        document.querySelectorAll('.cmp-var-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const ta = document.getElementById('cmp-template');
                ta.value += (ta.value && !ta.value.endsWith(' ') ? ' ' : '') + this.dataset.var;
                ta.focus();
            });
        });

        document.getElementById('cmp-file').addEventListener('change', function () {
            document.getElementById('cmp-file-name').textContent = this.files[0]?.name || '';
        });

        // Launch Campaign (multipart FormData to support CSV/TXT upload)
        document.getElementById('btn-launch-campaign').addEventListener('click', async function () {
            this.disabled = true;
            try {
                const fd = new FormData();
                fd.append('name', document.getElementById('cmp-name').value);
                fd.append('recipients', document.getElementById('cmp-recipients').value);
                fd.append('message_template', document.getElementById('cmp-template').value);
                fd.append('delay_ms', document.getElementById('cmp-delay').value);
                fd.append('use_queue', document.getElementById('cmp-use-queue').checked ? '1' : '0');
                const file = document.getElementById('cmp-file').files[0];
                if (file) fd.append('recipients_file', file);

                const res = await fetch(routes.launchCampaign, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: fd
                });
                const data = await res.json();
                const summary = data.data || {};
                renderFriendlyResult('cmp-result', res.ok && data.success, data.message || 'Done', [
                    { label: i18n.cmpTotal, value: summary.total ?? 0 },
                    { label: i18n.cmpSent, value: summary.sent ?? 0 },
                    { label: i18n.cmpFailed, value: summary.failed ?? 0 }
                ]);
                toast(data.message || 'Done', res.ok && data.success);
                updateStatsAndTables(data);
            } finally {
                this.disabled = false;
            }
        });

        // Refresh Logs
        document.getElementById('btn-refresh-logs').addEventListener('click', async function () {
            const res = await fetch(routes.logs, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            updateStatsAndTables(data);
        });
    })();
    </script>
</body>
</html>
