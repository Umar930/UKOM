<x-layouts.auth title="Daftar Akun">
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
            Daftar Akun
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Buat akun Owner warung atau Admin platform
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-lg">
        <div class="bg-white py-8 px-6 shadow-xl rounded-2xl sm:px-10 border border-gray-200">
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
                action="{{ route('register.submit') }}"
                class="space-y-6"
                x-data="registerForm()"
                @submit="submitForm($event)"
            >
                @csrf

                <!-- Jenis akun -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Akun <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors"
                               :class="role === 'owner' ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500' : 'border-gray-300 bg-white hover:bg-gray-50'">
                            <input type="radio" name="role" value="owner" x-model="role" @change="onRoleChange()" class="mt-1 h-4 w-4 text-emerald-600 border-gray-300 focus:ring-emerald-500">
                            <span>
                                <span class="block text-sm font-semibold text-gray-900">Owner Warung / Toko</span>
                                <span class="mt-0.5 block text-xs text-gray-500">Data diri + informasi warung</span>
                            </span>
                        </label>

                        <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition-colors"
                               :class="role === 'admin' ? 'border-emerald-500 bg-emerald-50 ring-1 ring-emerald-500' : 'border-gray-300 bg-white hover:bg-gray-50'">
                            <input type="radio" name="role" value="admin" x-model="role" @change="onRoleChange()" class="mt-1 h-4 w-4 text-emerald-600 border-gray-300 focus:ring-emerald-500">
                            <span>
                                <span class="block text-sm font-semibold text-gray-900">Admin Platform</span>
                                <span class="mt-0.5 block text-xs text-gray-500">Informasi Data diri</span>
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Indikator langkah (khusus owner) -->
                <div x-show="role === 'owner'" class="flex items-center justify-center gap-2">
                    <span class="h-1.5 w-12 rounded-full transition-colors" :class="step === 1 ? 'bg-emerald-600' : 'bg-emerald-300'"></span>
                    <span class="h-1.5 w-12 rounded-full transition-colors" :class="step === 2 ? 'bg-emerald-600' : 'bg-gray-200'"></span>
                    <span class="ml-1 text-xs font-medium text-gray-500" x-text="step === 1 ? 'Langkah 1 dari 2' : 'Langkah 2 dari 2'"></span>
                </div>

                <!-- ================= LANGKAH 1: DATA DIRI ================= -->
                <div x-show="step === 1" class="space-y-4">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            required
                            autocomplete="name"
                            placeholder="Nama lengkap Anda"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('name') border-red-500 @enderror"
                        >
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">Email <span class="text-red-500">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="nama@contoh.com"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('email') border-red-500 @enderror"
                        >
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1.5">Nomor Telepon</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="{{ old('phone') }}"
                            autocomplete="tel"
                            placeholder="08xxxxxxxxxx"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">Password <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input
                                :type="showPassword ? 'text' : 'password'"
                                id="password"
                                name="password"
                                required
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="block w-full px-4 pr-12 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('password') border-red-500 @enderror"
                            >
                            <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                </svg>
                            </button>
                        </div>
                        <x-password-strength name="password" confirm="password_confirmation" />
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1.5">Konfirmasi Password <span class="text-red-500">*</span></label>
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            id="password_confirmation"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="Ulangi password"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        >
                    </div>

                    <!-- Tombol lanjut (owner) -->
                    <div x-show="role === 'owner'">
                        <button type="button" @click="nextStep()" class="w-full flex justify-center items-center py-3 px-4 rounded-lg shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200">
                            Selanjutnya
                            <svg class="ml-2 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- ================= LANGKAH 2: INFORMASI WARUNG (OWNER) ================= -->
                <div x-show="role === 'owner' && step === 2" x-cloak class="space-y-4">
                    <div>
                        <label for="store_name" class="block text-sm font-medium text-gray-700 mb-1.5">Nama Warung / Toko <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            id="store_name"
                            name="store_name"
                            value="{{ old('store_name') }}"
                            placeholder="Contoh: Warung Bu Siti"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('store_name') border-red-500 @enderror"
                        >
                    </div>

                    <div>
                        <label for="store_address" class="block text-sm font-medium text-gray-700 mb-1.5">Alamat Warung</label>
                        <textarea
                            id="store_address"
                            name="store_address"
                            rows="2"
                            placeholder="Alamat lengkap warung"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        >{{ old('store_address') }}</textarea>
                    </div>

                    <div>
                        <label for="store_phone" class="block text-sm font-medium text-gray-700 mb-1.5">Telepon Warung</label>
                        <input
                            type="tel"
                            id="store_phone"
                            name="store_phone"
                            value="{{ old('store_phone') }}"
                            placeholder="08xxxxxxxxxx"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        >
                    </div>

                    <div>
                        <label for="store_category" class="block text-sm font-medium text-gray-700 mb-1.5">Kategori Bisnis</label>
                        <select
                            id="store_category"
                            name="store_category"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        >
                            <option value="">Pilih kategori (opsional)</option>
                            <option value="Toko Kelontong & Sembako" {{ old('store_category') == 'Toko Kelontong & Sembako' ? 'selected' : '' }}>Toko Kelontong & Sembako</option>
                            <option value="Warung Kelontong & Sembako" {{ old('store_category') == 'Warung Kelontong & Sembako' ? 'selected' : '' }}>Warung Kelontong & Sembako</option>
                            <option value="Warung Makan" {{ old('store_category') == 'Warung Makan' ? 'selected' : '' }}>Warung Makan</option>
                            <option value="Minimarket" {{ old('store_category') == 'Minimarket' ? 'selected' : '' }}>Minimarket</option>
                            <option value="Lainnya" {{ old('store_category') == 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label for="operational_hours" class="block text-sm font-medium text-gray-700 mb-1.5">Jam Operasional</label>
                        <input
                            type="text"
                            id="operational_hours"
                            name="operational_hours"
                            value="{{ old('operational_hours') }}"
                            placeholder="Contoh: Senin-Sabtu 07.00 - 21.00"
                            class="block w-full px-4 py-2.5 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                        >
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2">
                        <button type="button" @click="step = 1" class="w-full sm:w-auto inline-flex justify-center items-center py-2.5 px-4 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <svg class="mr-2 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Kembali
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
                                <div id="turnstile-register" class="flex items-center">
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
                        <button type="button" x-show="captchaError" x-cloak @click="resetCaptcha()" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 underline whitespace-nowrap">
                            Muat ulang captcha
                        </button>
                    </div>
                </div>

                <!-- Tombol submit -->
                <div>
                    <button
                        type="submit"
                        :disabled="loading"
                        x-show="role === 'admin' || step === 2"
                        class="relative w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <svg x-show="loading" class="animate-spin -ml-1 mr-2 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" x-cloak>
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span x-text="loading ? 'Memproses...' : 'Daftar Sekarang'">Daftar Sekarang</span>
                    </button>
                </div>
            </form>

            <p class="mt-6 text-center text-sm text-gray-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">Masuk di sini</a>
            </p>
        </div>

        <p class="mt-6 text-center text-sm text-gray-500">
            &copy; {{ date('Y') }} WarungGo. All rights reserved.
        </p>
    </div>

    {{-- Cloudflare Turnstile (explicit render) --}}
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>

    <script>
        window.registerForm = function () {
            const hasStoreErrors = @json($errors->has('store_name') || $errors->has('store_address') || $errors->has('store_phone') || $errors->has('store_category') || $errors->has('operational_hours'));

            return {
                step: ({{ old('role', 'owner') === 'owner' && ($errors->has('store_name') || old('store_name')) ? 2 : 1 }}),
                role: @json(old('role', 'owner')),
                loading: false,
                showPassword: false,
                siteKey: @json(config('services.turnstile.site_key')),
                captchaToken: '',
                captchaError: '',
                widgetId: null,
                retryCount: 0,
                retryTimer: null,

                init() {
                    if (!this.siteKey) {
                        this.captchaError = 'Site key captcha belum dikonfigurasi. Hubungi administrator.';
                        return;
                    }

                    if (hasStoreErrors && this.role === 'owner') {
                        this.step = 2;
                    }

                    this.waitForApi(0);
                },

                onRoleChange() {
                    if (this.role === 'admin') {
                        this.step = 1;
                    }
                },

                nextStep() {
                    const form = document.querySelector('form[action="{{ route('register.submit') }}"]');

                    // Validasi HTML5 untuk field langkah 1 sebelum lanjut.
                    if (form && form.reportValidity && !form.reportValidity()) {
                        return;
                    }

                    this.step = 2;
                },

                waitForApi(attempt) {
                    if (typeof window.turnstile !== 'undefined') {
                        return this.renderWidget();
                    }

                    if (attempt >= 150) {
                        this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha" untuk mencoba lagi.';
                        return;
                    }

                    setTimeout(() => this.waitForApi(attempt + 1), 100);
                },

                renderWidget() {
                    const container = document.getElementById('turnstile-register');

                    if (!container || typeof window.turnstile === 'undefined') {
                        return this.retryLater();
                    }

                    if (this.widgetId !== null) {
                        try {
                            window.turnstile.remove(this.widgetId);
                        } catch (e) {
                            // abaikan widget lama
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
                            'refresh-expired': 'auto',
                            callback: (token) => {
                                this.captchaToken = token;
                                this.captchaError = '';
                                this.retryCount = 0;
                            },
                            'expired-callback': () => {
                                this.captchaToken = '';
                                this.captchaError = 'Verifikasi captcha kedaluwarsa. Silakan centang ulang.';
                            },
                            'error-callback': () => {
                                this.captchaToken = '';
                                this.retryLater();
                            },
                        });
                    } catch (e) {
                        this.retryLater();
                    }
                },

                retryLater() {
                    if (this.retryCount >= 2) {
                        this.captchaError = 'Captcha gagal dimuat. Klik "Muat ulang captcha" untuk mencoba lagi.';
                        return;
                    }

                    this.retryCount += 1;
                    clearTimeout(this.retryTimer);
                    this.retryTimer = setTimeout(() => this.renderWidget(), 1500);
                },

                resetCaptcha() {
                    this.retryCount = 0;
                    this.captchaError = '';
                    this.captchaToken = '';

                    if (this.widgetId !== null && typeof window.turnstile !== 'undefined') {
                        try {
                            window.turnstile.reset(this.widgetId);

                            return;
                        } catch (e) {
                            // lanjut render ulang
                        }
                    }

                    this.renderWidget();
                },

                submitForm(event) {
                    if (this.role === 'owner' && this.step !== 2) {
                        event.preventDefault();
                        this.step = 2;

                        return false;
                    }

                    if (!this.captchaToken) {
                        event.preventDefault();
                        this.captchaError = 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu sebelum mendaftar.';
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
