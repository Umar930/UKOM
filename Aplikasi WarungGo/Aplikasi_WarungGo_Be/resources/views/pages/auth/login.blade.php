<x-layouts.auth title="Login">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <!-- Logo -->
        <div class="flex justify-center">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-14 h-14 bg-emerald-600 rounded-2xl shadow-lg">
                    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
        <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-gray-900">
            WarungGo
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Masuk ke Admin Panel
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-xl rounded-2xl sm:px-10 border border-gray-200">
            <!-- Success Alert (mis. setelah reset password) -->
            @if (session('success'))
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <div class="flex items-center gap-2 text-emerald-800">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            <!-- Error Alert -->
            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex items-center gap-2 text-red-800">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-sm font-medium">{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <form
                method="POST"
                action="{{ route('login.submit') }}"
                class="space-y-6"
                x-data="loginForm()"
                @submit="submitForm($event)"
            >
                @csrf

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Email
                    </label>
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

                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Password
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            required
                            autocomplete="current-password"
                            class="block w-full pl-10 pr-12 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-colors duration-200"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                        >
                            <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            <svg x-show="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Cloudflare Turnstile Captcha -->
                <div>
                    <div
                        class="rounded-lg border p-3 transition-colors duration-200"
                        :class="captchaError ? 'border-red-300 bg-red-50' : 'border-gray-300 bg-gray-50'"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-h-[65px] flex items-center justify-start min-w-0">
                                <span
                                    x-show="widgetId === null"
                                    x-text="captchaError ? 'Verifikasi captcha belum dapat dimuat.' : 'Memuat verifikasi captcha…'"
                                    class="text-xs text-gray-400"
                                >Memuat verifikasi captcha…</span>
                                <div id="turnstile-widget" class="flex items-center">
                                    {{-- widget Cloudflare Turnstile dirender di sini --}}
                                </div>
                            </div>
                        </div>
                        <div x-show="captchaError" x-cloak class="mt-2 flex items-start gap-2 text-red-700">
                            <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                            </svg>
                            <span class="text-xs font-medium" x-text="captchaError"></span>
                        </div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                        <button
                            type="button"
                            x-show="captchaError"
                            x-cloak
                            @click="resetCaptcha()"
                            class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 underline whitespace-nowrap"
                        >
                            Muat ulang captcha
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            {{ old('remember') ? 'checked' : '' }}
                            class="h-4 w-4 text-emerald-600 border-gray-300 rounded focus:ring-emerald-500 cursor-pointer"
                        >
                        <label for="remember" class="ml-2 block text-sm text-gray-700 cursor-pointer">
                            Ingat saya
                        </label>
                    </div>

                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">
                        Lupa password?
                    </a>
                </div>

                <!-- Submit Button -->
                <div>
                    <button
                        type="submit"
                        :disabled="loading"
                        class="relative w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg
                            x-show="loading"
                            class="animate-spin -ml-1 mr-2 h-5 w-5 text-white"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            style="display: none;"
                        >
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="loading ? 'Memproses...' : 'Masuk'">Masuk</span>
                    </button>
                </div>
            </form>
            <!-- Divider -->
            <div class="mt-6 relative">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-300"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-2 bg-white text-gray-500">Atau masuk dengan</span>
                </div>
            </div>

            <!-- Tombol Google -->
            <div class="mt-6">
                <a
                    href="{{ route('auth.google') }}"
                    class="w-full flex justify-center items-center gap-3 py-2.5 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24">
                        <path fill="#EA4335" d="M12 5c1.6 0 3 .6 4.1 1.6l3.1-3.1C17.3 1.7 14.8 1 12 1 7.5 1 3.7 3.6 1.9 7.3l3.7 2.9C6.5 7.3 9 5 12 5z"/>
                        <path fill="#4285F4" d="M23.5 12.3c0-.8-.1-1.6-.2-2.3H12v4.5h6.5c-.3 1.5-1.1 2.8-2.4 3.7l3.7 2.9c2.2-2 3.7-5 3.7-8.8z"/>
                        <path fill="#FBBC05" d="M5.6 14.8c-.2-.7-.4-1.5-.4-2.3s.2-1.6.4-2.3L1.9 7.3C.7 9.7 0 10.8 0 12s.7 2.3 1.9 4.7l3.7-2.9z"/>
                        <path fill="#34A853" d="M12 23c3.2 0 6-1.1 8-3l-3.7-2.9c-1.1.7-2.5 1.2-4.3 1.2-3 0-5.5-2.3-6.4-5.2L1.9 16C3.7 19.7 7.5 23 12 23z"/>
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>
            </div>
        </div>

        <!-- Daftar Akun -->
        <p class="mt-6 text-center text-sm text-gray-600">
            Belum punya akun?
            <a href="{{ route('register') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Daftar sekarang</a>
        </p>

        <!-- Footer -->
        <p class="mt-4 text-center text-sm text-gray-500">
            &copy; {{ date('Y') }} WarungGo. All rights reserved.
        </p>
    </div>

    {{-- Cloudflare Turnstile (explicit render) --}}
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>

    <script>
        window.loginForm = function () {
            return {
                loading: false,
                showPassword: false,
                siteKey: @json(config('services.turnstile.site_key')),
                captchaToken: '',
                captchaError: '',
                widgetId: null,
                retryCount: 0,
                retryTimer: null,
                watchdogTimer: null,
                showHostname: false,

                init() {
                    if (!this.siteKey) {
                        this.captchaError = 'Site key captcha belum dikonfigurasi. Hubungi administrator.';
                        return;
                    }

                    this.waitForApi(0);

                    // Pengaman: kalau karena sebab apa pun widget belum tampil setelah 5 detik,
                    // render ulang sekali lagi (halaman tidak boleh kosong tanpa captcha).
                    this.watchdogTimer = setTimeout(() => {
                        if (this.widgetId === null) {
                            this.renderWidget(true);
                        }
                    }, 5000);
                },

                // 1) Tunggu api.js tersedia (maks ~15 detik).
                waitForApi(attempt) {
                    if (typeof window.turnstile !== 'undefined') {
                        return this.startWhenLoaded(false);
                    }

                    if (attempt >= 150) {
                        this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha" untuk mencoba lagi.';
                        return;
                    }

                    setTimeout(() => this.waitForApi(attempt + 1), 100);
                },

                // 2) Render setelah halaman siap, tetapi JANGAN menunggu selamanya:
                //    event load bisa tertunda (aset lambat), jadi ada batas 2,5 detik.
                startWhenLoaded(alreadyWaited) {
                    if (document.readyState === 'complete' || alreadyWaited) {
                        return this.whenApiReady();
                    }

                    let handled = false;
                    const proceed = () => {
                        if (handled) {
                            return;
                        }
                        handled = true;
                        this.whenApiReady();
                    };

                    window.addEventListener('load', proceed, { once: true });
                    setTimeout(proceed, 2500);
                },

                // 3) turnstile.ready() memastikan API Cloudflare selesai inisialisasi,
                //    dengan batas waktu 2,5 detik agar tidak macet.
                whenApiReady() {
                    let handled = false;
                    const proceed = () => {
                        if (handled) {
                            return;
                        }
                        handled = true;
                        this.waitForContainer(0);
                    };

                    if (typeof window.turnstile.ready === 'function') {
                        try {
                            window.turnstile.ready(proceed);
                        } catch (e) {
                            proceed();
                        }
                    } else {
                        proceed();
                    }

                    setTimeout(proceed, 2500);
                },

                // 4) Tunggu container punya ukuran, maksimal 2 detik, lalu render.
                waitForContainer(attempt) {
                    const container = document.getElementById('turnstile-widget');

                    if (!container) {
                        if (attempt < 20) {
                            return setTimeout(() => this.waitForContainer(attempt + 1), 100);
                        }
                        return this.renderWidget(true);
                    }

                    if (container.offsetWidth === 0 && attempt < 20) {
                        return setTimeout(() => this.waitForContainer(attempt + 1), 100);
                    }

                    this.renderWidget();
                },

                renderWidget(force) {
                    force = force === true;

                    if (this.widgetId !== null && !force) {
                        return;
                    }

                    if (typeof window.turnstile === 'undefined') {
                        return this.retryLater();
                    }

                    const container = document.getElementById('turnstile-widget');

                    if (!container) {
                        return this.retryLater();
                    }

                    if (this.widgetId !== null) {
                        try {
                            window.turnstile.remove(this.widgetId);
                        } catch (e) {
                            // abaikan: widget lama mungkin sudah tidak ada
                        }
                        this.widgetId = null;
                    }

                    container.innerHTML = '';

                    try {
                        this.widgetId = window.turnstile.render(container, {
                            sitekey: this.siteKey,
                            theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
                            language: 'id',
                            retry: 'auto',
                            'retry-interval': 5000,
                            'refresh-expired': 'auto',
                            'refresh-timeout': 'auto',
                            callback: (token) => {
                                this.captchaToken = token;
                                this.captchaError = '';
                                this.retryCount = 0;
                                clearTimeout(this.watchdogTimer);
                            },
                            'expired-callback': () => {
                                this.captchaToken = '';
                                this.captchaError = 'Verifikasi captcha kedaluwarsa. Silakan centang ulang.';
                            },
                            'timeout-callback': () => {
                                this.captchaToken = '';
                                this.retryLater();
                            },
                            'error-callback': (code) => {
                                this.captchaToken = '';
                                const c = String(code === undefined || code === null ? '' : code);

                                // 110200 / 400021 = hostname halaman belum diizinkan pada site key.
                                // Tidak ada gunanya retry; harus didaftarkan di dashboard Cloudflare.
                                if (c === '110200' || c === '400021') {
                                    this.showHostname = true;
                                    this.captchaError = 'Hostname halaman ini belum diizinkan untuk site key captcha (kode ' + c + '). '
                                        + 'Tambahkan hostname di bawah pada Cloudflare Dashboard > Turnstile > widget Anda > Hostnames, lalu muat ulang halaman.';

                                    return;
                                }

                                // 110100 / 110110 / 400020 / 400070 = site key salah atau dinonaktifkan.
                                if (c === '110100' || c === '110110' || c === '400020' || c === '400070') {
                                    this.captchaError = 'Site key captcha tidak valid atau dinonaktifkan (kode ' + c + '). Periksa TURNSTILE_SITE_KEY di .env.';

                                    return;
                                }

                                this.retryLater();
                            },
                        });
                    } catch (e) {
                        this.retryLater();
                    }
                },

                // Coba render ulang otomatis tanpa perlu refresh halaman.
                retryLater() {
                    if (this.retryCount >= 2) {
                        this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha" untuk mencoba lagi.';
                        return;
                    }

                    this.retryCount += 1;
                    clearTimeout(this.retryTimer);
                    this.retryTimer = setTimeout(() => this.renderWidget(true), 1500);
                },

                resetCaptcha() {
                    this.retryCount = 0;
                    this.captchaError = '';
                    this.captchaToken = '';
                    this.showHostname = false;

                    if (this.widgetId !== null && typeof window.turnstile !== 'undefined') {
                        try {
                            window.turnstile.reset(this.widgetId);

                            return;
                        } catch (e) {
                            // lanjut render ulang di bawah
                        }
                    }

                    this.renderWidget(true);
                },

                hostLabel() {
                    return (window.location && window.location.hostname) ? window.location.hostname : '';
                },

                copyHostname() {
                    const text = this.hostLabel();

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text);
                    } else {
                        window.prompt('Salin hostname berikut:', text);
                    }
                },

                submitForm(event) {
                    const form = event.target;
                    const emailFilled = form.email.value.trim().length > 0;
                    const passwordFilled = form.password.value.trim().length > 0;

                    // Validasi keamanan: email & password sudah terisi tetapi captcha belum dicentang.
                    if (!this.captchaToken) {
                        event.preventDefault();
                        this.captchaError = (emailFilled && passwordFilled)
                            ? 'Email dan password sudah terisi, tetapi captcha belum diverifikasi. Centang "Saya bukan robot" lalu coba lagi.'
                            : 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu sebelum masuk.';
                        this.loading = false;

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
