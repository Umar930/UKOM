<x-layouts.auth title="Lupa Password">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex justify-center">
            <div class="flex items-center justify-center w-14 h-14 bg-emerald-600 rounded-2xl shadow-lg">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                </svg>
            </div>
        </div>
        <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-gray-900">
            Lupa Password
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Langkah 1 dari 3 &mdash; Masukkan email akun Anda
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-xl rounded-2xl sm:px-10 border border-gray-200">
            {{-- Langkah-langkah --}}
            <div class="mb-6 flex items-center justify-center gap-2">
                <span class="h-1.5 w-10 rounded-full bg-emerald-600"></span>
                <span class="h-1.5 w-6 rounded-full bg-gray-200"></span>
                <span class="h-1.5 w-6 rounded-full bg-gray-200"></span>
            </div>

            @if (session('status'))
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <p class="text-sm font-medium text-emerald-800">{{ session('status') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex items-center gap-2 text-red-800">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-sm font-medium">{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('password.email') }}"
                class="space-y-6"
                x-data="forgotPasswordForm()"
                @submit="submitForm($event)"
            >
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"></path>
                            </svg>
                        </div>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="owner@warunggo.com"
                            required
                            autocomplete="email"
                            class="block w-full pl-10 pr-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors duration-200 @error('email') border-red-500 @enderror"
                        >
                    </div>
                </div>

                {{-- Cloudflare Turnstile --}}
                <div>
                    <div
                        class="rounded-lg border p-3 transition-colors duration-200"
                        :class="captchaError ? 'border-red-300 bg-red-50' : 'border-gray-300 bg-gray-50'"
                    >
                        <div class="min-h-[65px] flex items-center justify-start">
                            <span x-show="widgetId === null" class="text-xs text-gray-400">Memuat verifikasi captcha…</span>
                            <div id="turnstile-widget" class="flex items-center"></div>
                        </div>
                        <div x-show="captchaError" x-cloak class="mt-2 flex items-start gap-2 text-red-700">
                            <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                            </svg>
                            <span class="text-xs font-medium" x-text="captchaError"></span>
                        </div>
                    </div>
                    <button
                        type="button"
                        x-show="captchaError"
                        x-cloak
                        @click="resetCaptcha()"
                        class="mt-2 text-xs font-semibold text-emerald-700 hover:text-emerald-800 underline"
                    >
                        Muat ulang captcha
                    </button>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="relative w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <span x-text="loading ? 'Mengirim kode OTP...' : 'Kirim Kode OTP'">Kirim Kode OTP</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                Ingat password Anda?
                <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Kembali ke Login</a>
            </p>
        </div>
    </div>

    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
    <script>
        window.forgotPasswordForm = function () {
            return {
                loading: false,
                siteKey: @json(config('services.turnstile.site_key')),
                captchaToken: '',
                captchaError: '',
                widgetId: null,
                retryCount: 0,

                init() {
                    if (!this.siteKey) {
                        this.captchaError = 'Site key captcha belum dikonfigurasi. Hubungi administrator.';
                        return;
                    }
                    this.waitForApi(0);
                },

                waitForApi(attempt) {
                    if (typeof window.turnstile !== 'undefined') {
                        return this.renderWidget();
                    }
                    if (attempt >= 150) {
                        this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha".';
                        return;
                    }
                    setTimeout(() => this.waitForApi(attempt + 1), 100);
                },

                renderWidget() {
                    const container = document.getElementById('turnstile-widget');
                    if (!container) {
                        if (this.retryCount < 20) {
                            this.retryCount++;
                            return setTimeout(() => this.renderWidget(), 100);
                        }
                        return;
                    }
                    if (this.widgetId !== null) {
                        try { window.turnstile.remove(this.widgetId); } catch (e) {}
                        this.widgetId = null;
                    }
                    container.innerHTML = '';
                    try {
                        this.widgetId = window.turnstile.render(container, {
                            sitekey: this.siteKey,
                            theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
                            language: 'id',
                            callback: (token) => { this.captchaToken = token; this.captchaError = ''; },
                            'expired-callback': () => {
                                this.captchaToken = '';
                                this.captchaError = 'Verifikasi captcha kedaluwarsa. Silakan centang ulang.';
                            },
                            'error-callback': () => {
                                this.captchaToken = '';
                                this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha".';
                            },
                        });
                    } catch (e) {
                        this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha".';
                    }
                },

                resetCaptcha() {
                    this.captchaError = '';
                    this.captchaToken = '';
                    this.retryCount = 0;
                    if (this.widgetId !== null && typeof window.turnstile !== 'undefined') {
                        try {
                            window.turnstile.reset(this.widgetId);
                            return;
                        } catch (e) {}
                    }
                    this.renderWidget();
                },

                submitForm(event) {
                    // Captcha wajib diverifikasi sebelum OTP dikirim.
                    if (!this.captchaToken) {
                        event.preventDefault();
                        this.captchaError = 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.';
                        return false;
                    }
                    this.captchaError = '';
                    this.loading = true;
                    return true;
                },
            };
        };
    </script>
</x-layouts.auth>
