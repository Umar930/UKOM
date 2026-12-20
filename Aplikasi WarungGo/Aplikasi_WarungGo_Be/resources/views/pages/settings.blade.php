@php
    $isAdmin = auth()->user()->role === 'admin';
@endphp

<x-layouts.app :title="$isAdmin ? 'Pengaturan Admin' : 'Pengaturan Owner'">
    <div class="max-w-4xl mx-auto">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Pengaturan</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $isAdmin
                    ? 'Preferensi panel admin: tampilan, bahasa, dan keamanan akun. Manajemen data platform ada di menu Manajemen Platform.'
                    : 'Kelola preferensi tampilan, bahasa, dan keamanan akun warung Anda.' }}
            </p>
        </div>

        <!-- Alert Messages -->
        @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-theme-700 rounded-lg">
            {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg">
            {{ session('error') }}
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="space-y-6" x-data="{ 
            darkMode: localStorage.getItem('darkMode') === 'true',
            sidebarCompact: localStorage.getItem('sidebarCompact') === 'true',
            notifications: JSON.parse(localStorage.getItem('notificationsSettings')) || {
                email: true,
                push: true,
                sms: false,
                orderUpdates: true,
                productAlerts: true,
                promotions: false,
                reports: true,
                paymentAlerts: true,
                userAlerts: true
            },
            init() {
                // Simpan preferensi awal agar berlaku di seluruh halaman.
                this.saveLanguageSettings();

                this.$watch('notifications', value => {
                    localStorage.setItem('notificationsSettings', JSON.stringify(value));
                });
            },
            themeColor: localStorage.getItem('themeColor') || 'emerald',
            language: localStorage.getItem('language') || 'id',
            currency: localStorage.getItem('currency') || 'IDR',
            timezone: localStorage.getItem('timezone') || 'Asia/Jakarta',
            toggleDarkMode() {
                this.darkMode = !this.darkMode;
                localStorage.setItem('darkMode', this.darkMode);
                document.documentElement.classList.toggle('dark', this.darkMode);
                window.dispatchEvent(new CustomEvent('darkmode-toggled', { detail: this.darkMode }));
            },
            toggleSidebarCompact() {
                this.sidebarCompact = !this.sidebarCompact;
                localStorage.setItem('sidebarCompact', this.sidebarCompact);
                window.dispatchEvent(new CustomEvent('sidebar-compact-toggled', { detail: this.sidebarCompact }));
            },
            setThemeColor(color) {
                this.themeColor = color;
                localStorage.setItem('themeColor', color);
                window.dispatchEvent(new CustomEvent('theme-color-changed', { detail: color }));
            },
            saveLanguageSettings() {
                localStorage.setItem('language', this.language);
                localStorage.setItem('currency', this.currency);
                localStorage.setItem('timezone', this.timezone);
                // Dispatch events for other components
                window.dispatchEvent(new CustomEvent('language-changed', { detail: this.language }));
                window.dispatchEvent(new CustomEvent('currency-changed', { detail: this.currency }));
                window.dispatchEvent(new CustomEvent('timezone-changed', { detail: this.timezone }));
            },
            // Preview harus membaca this.currency / this.timezone agar Alpine
            // menghitung ulang saat user mengganti pilihan (tanpa reload).
            previewMoney() {
                const amount = 150000;
                const currency = this.currency === 'USD' ? 'USD' : 'IDR';
                const digits = currency === 'USD' ? 2 : 0;

                return new Intl.NumberFormat(currency === 'USD' ? 'en-US' : 'id-ID', {
                    style: 'currency',
                    currency: currency,
                    minimumFractionDigits: digits,
                    maximumFractionDigits: digits
                }).format(currency === 'USD' ? amount / 16000 : amount);
            },
            previewDate() {
                const locale = this.language === 'id' ? 'id-ID' : 'en-US';
                const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };

                try {
                    return new Intl.DateTimeFormat(locale, { timeZone: this.timezone, ...options }).format(new Date());
                } catch (e) {
                    return new Intl.DateTimeFormat(locale, options).format(new Date());
                }
            }
        }" 
        x-init="$watch('language', () => saveLanguageSettings()); $watch('currency', () => saveLanguageSettings()); $watch('timezone', () => saveLanguageSettings())"
        @darkmode-toggled.window="darkMode = $event.detail">
        
            @if($isAdmin)
            <!-- Ringkasan Platform (admin) -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-4 border-b border-gray-200 flex items-center gap-3">
                    <div class="p-2 bg-theme-100 rounded-lg">
                        <svg class="w-5 h-5 text-theme-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-12h8V3h-8v6z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Ringkasan Platform</h3>
                        <p class="text-sm text-gray-500">Data yang Anda kelola lewat menu Manajemen Platform</p>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                        <a href="{{ route('users') }}" class="p-3 rounded-lg border border-gray-200 hover:border-theme-300 hover:bg-theme-50/50 transition-colors">
                            <p class="text-xs text-gray-500">Total User</p>
                            <p class="text-xl font-bold text-gray-900">{{ number_format($platformSummary['users'], 0, ',', '.') }}</p>
                        </a>
                        <a href="{{ route('stores') }}" class="p-3 rounded-lg border border-gray-200 hover:border-theme-300 hover:bg-theme-50/50 transition-colors">
                            <p class="text-xs text-gray-500">Total Warung</p>
                            <p class="text-xl font-bold text-gray-900">{{ number_format($platformSummary['stores'], 0, ',', '.') }}</p>
                        </a>
                        <a href="{{ route('categories') }}" class="p-3 rounded-lg border border-gray-200 hover:border-theme-300 hover:bg-theme-50/50 transition-colors">
                            <p class="text-xs text-gray-500">Total Kategori</p>
                            <p class="text-xl font-bold text-gray-900">{{ number_format($platformSummary['categories'], 0, ',', '.') }}</p>
                        </a>
                        <a href="{{ route('units') }}" class="p-3 rounded-lg border border-gray-200 hover:border-theme-300 hover:bg-theme-50/50 transition-colors">
                            <p class="text-xs text-gray-500">Total Satuan</p>
                            <p class="text-xl font-bold text-gray-900">{{ number_format($platformSummary['units'], 0, ',', '.') }}</p>
                        </a>
                        <a href="{{ route('payment-methods') }}" class="p-3 rounded-lg border border-gray-200 hover:border-theme-300 hover:bg-theme-50/50 transition-colors">
                            <p class="text-xs text-gray-500">Metode Bayar</p>
                            <p class="text-xl font-bold text-gray-900">{{ number_format($platformSummary['payment_methods'], 0, ',', '.') }}</p>
                        </a>
                    </div>

                    @if($platformSummary['activities']->count() > 0)
                    <div>
                        <p class="text-sm font-medium text-gray-700 mb-2">Aktivitas terakhir</p>
                        <ul class="space-y-2">
                            @foreach($platformSummary['activities'] as $activity)
                            <li class="flex items-start justify-between gap-3 text-sm">
                                <span class="text-gray-700">
                                    <span class="font-medium">{{ $activity->actor_name ?: 'Sistem' }}</span>
                                    — {{ $activity->description }}
                                </span>
                                <span class="text-xs text-gray-400 whitespace-nowrap">{{ $activity->created_at?->diffForHumans() }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Notification Settings -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-4 border-b border-gray-200 flex items-center gap-3">
                    <div class="p-2 bg-theme-100 rounded-lg">
                        <svg class="w-5 h-5 text-theme-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Notifikasi Toko</h3>
                        <p class="text-sm text-gray-500">Kelola preferensi notifikasi sistem</p>
                    </div>
                </div>

                <div class="p-6">
                        <!-- System Notifications -->
                        <div class="space-y-4">
                            <h4 class="text-sm font-medium text-gray-900 border-b border-gray-100 pb-2 dark:text-gray-100 dark:border-gray-700">Notifikasi Sistem</h4>
                            
                            <!-- Pesanan Baru -->
                            <label class="flex items-center justify-between cursor-pointer">
                                <div>
                                    <span class="text-sm text-gray-700 block dark:text-gray-300">Pesanan Baru</span>
                                    <span class="text-xs text-gray-500 block dark:text-gray-400">Notifikasi saat ada pesanan masuk</span>
                                </div>
                                <div class="relative">
                                    <input type="checkbox" x-model="notifications.orderUpdates" class="sr-only">
                                    <div class="toggle-track block w-10 h-6 rounded-full transition-colors" :class="notifications.orderUpdates ? 'is-on' : ''"></div>
                                    <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform" :class="notifications.orderUpdates ? 'transform translate-x-4' : ''"></div>
                                </div>
                            </label>

                                                        <!-- Peringatan Stok & Habis -->
                            <label class="flex items-center justify-between cursor-pointer">
                                <div>
                                    <span class="text-sm text-gray-700 block dark:text-gray-300">Peringatan Produk</span>
                                    <span class="text-xs text-gray-500 block dark:text-gray-400">Notifikasi saat stok menipis dan habis</span>
                                </div>
                                <div class="relative">
                                    <input type="checkbox" x-model="notifications.productAlerts" class="sr-only">
                                    <div class="toggle-track block w-10 h-6 rounded-full transition-colors" :class="notifications.productAlerts ? 'is-on' : ''"></div>
                                    <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform" :class="notifications.productAlerts ? 'transform translate-x-4' : ''"></div>
                                </div>
                            </label>

                            <!-- Status Pembayaran -->
                            <label class="flex items-center justify-between cursor-pointer">
                                <div>
                                    <span class="text-sm text-gray-700 block dark:text-gray-300">Status Pembayaran</span>
                                    <span class="text-xs text-gray-500 block dark:text-gray-400">Notifikasi semua status pembayaran (Sukses, Gagal, Dibatalkan)</span>
                                </div>
                                <div class="relative">
                                    <input type="checkbox" x-model="notifications.paymentAlerts" class="sr-only">
                                    <div class="toggle-track block w-10 h-6 rounded-full transition-colors" :class="notifications.paymentAlerts ? 'is-on' : ''"></div>
                                    <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform" :class="notifications.paymentAlerts ? 'transform translate-x-4' : ''"></div>
                                </div>
                            </label>

                            <!-- Perubahan Data User -->
                            <label class="flex items-center justify-between cursor-pointer">
                                <div>
                                    <span class="text-sm text-gray-700 block dark:text-gray-300">Perubahan Data User</span>
                                    <span class="text-xs text-gray-500 block dark:text-gray-400">Notifikasi saat user baru ditambahkan atau dihapus</span>
                                </div>
                                <div class="relative">
                                    <input type="checkbox" x-model="notifications.userAlerts" class="sr-only">
                                    <div class="toggle-track block w-10 h-6 rounded-full transition-colors" :class="notifications.userAlerts ? 'is-on' : ''"></div>
                                    <div class="dot absolute left-1 top-1 bg-white w-4 h-4 rounded-full transition-transform" :class="notifications.userAlerts ? 'transform translate-x-4' : ''"></div>
                                </div>
                            </label>

                                                    
                            <!-- History Notifikasi -->
                            <div class="mt-6 pt-4 border-t border-gray-100">
                                <a href="{{ route('notifications.index') }}" class="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition-colors group cursor-pointer">
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 bg-theme-50 rounded-lg text-theme-600 group-hover:bg-theme-100 transition-colors">
                                            <svg class="w-5 h-5 line-clamp-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="text-sm font-medium text-gray-900 block group-hover:text-theme-600 transition-colors">History Notifikasi</span>
                                            <span class="text-xs text-gray-500 block">Jelajahi rincian semua riwayat notifikasi secara lengkap</span>
                                        </div>
                                    </div>
                                    <svg class="w-5 h-5 text-gray-400 group-hover:text-theme-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </a>
                            </div>
                        </div>
                </div>
            </div>

            <!-- Appearance Settings -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-4 border-b border-gray-200 flex items-center gap-3">
                    <div class="p-2 bg-theme-100 rounded-lg">
                        <svg class="w-5 h-5 text-theme-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Tampilan</h3>
                        <p class="text-sm text-gray-500">Kustomisasi tampilan aplikasi</p>
                    </div>
                </div>

                                <div class="p-6 space-y-6">
                    <!-- Dark Mode Toggle -->
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-medium text-gray-900">Mode Gelap</h4>
                            <p class="text-sm text-gray-500">Ubah tampilan menjadi gelap</p>
                        </div>
                        <button type="button" @click="toggleDarkMode()" class="toggle-track relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-theme-500 focus:ring-offset-2" :class="darkMode ? 'is-on' : ''">
                            <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out" :class="darkMode ? 'translate-x-5' : 'translate-x-0'"></span>
                        </button>
                    </div>

                    <!-- Theme Color -->
                    <div>
                        <h4 class="text-sm font-medium text-gray-900 mb-3">Warna Tema</h4>
                        <div class="flex gap-3">
                            <button type="button" @click="setThemeColor('emerald')" class="w-8 h-8 rounded-full bg-emerald-500 ring-2 ring-offset-2" :class="themeColor === 'emerald' ? 'ring-emerald-500' : 'ring-transparent'"></button>
                            <button type="button" @click="setThemeColor('blue')" class="w-8 h-8 rounded-full bg-blue-500 ring-2 ring-offset-2" :class="themeColor === 'blue' ? 'ring-blue-500' : 'ring-transparent'"></button>
                            <button type="button" @click="setThemeColor('amber')" class="w-8 h-8 rounded-full bg-amber-500 ring-2 ring-offset-2" :class="themeColor === 'amber' ? 'ring-amber-500' : 'ring-transparent'"></button>
                            <button type="button" @click="setThemeColor('purple')" class="w-8 h-8 rounded-full bg-purple-500 ring-2 ring-offset-2" :class="themeColor === 'purple' ? 'ring-purple-500' : 'ring-transparent'"></button>
                            <button type="button" @click="setThemeColor('rose')" class="w-8 h-8 rounded-full bg-rose-500 ring-2 ring-offset-2" :class="themeColor === 'rose' ? 'ring-rose-500' : 'ring-transparent'"></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Language Settings -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-4 border-b border-gray-200 flex items-center gap-3">
                    <div class="p-2 bg-theme-100 rounded-lg">
                        <svg class="w-5 h-5 text-theme-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Bahasa & Regional</h3>
                        <p class="text-sm text-gray-500">Pengaturan bahasa dan format regional</p>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Bahasa Aplikasi</label>
                        <select x-model="language" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-theme-500 focus:border-theme-500">
                            <option value="id">Bahasa Indonesia (id)</option>
                            <option value="en">English (en)</option>
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Label antarmuka umum (menu, tombol, filter) dan format tanggal mengikuti bahasa yang dipilih.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Format Mata Uang</label>
                        <select x-model="currency" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-theme-500 focus:border-theme-500">
                            <option value="IDR">IDR - Rupiah Indonesia (Rp)</option>
                            <option value="USD">USD - US Dollar ($)</option>
                        </select>
                        <p class="text-xs text-gray-400 mt-1">Nilai transaksi tetap tersimpan dalam Rupiah. Mode USD hanya mengubah tampilan dengan kurs 1 USD = 16.000 Rupiah.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Zona Waktu</label>
                        <select x-model="timezone" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-theme-500 focus:border-theme-500">
                            <option value="Asia/Jakarta">WIB - Jakarta (GMT+7)</option>
                            <option value="Asia/Makassar">WITA - Makassar (GMT+8)</option>
                            <option value="Asia/Jayapura">WIT - Jayapura (GMT+9)</option>
                        </select>
                    </div>

                    <!-- Preview Section -->
                    <div class="mt-6 p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Preview Format</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Contoh Mata Uang:</span>
                                <span class="font-medium text-gray-900" x-text="previewMoney()"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Contoh Tanggal:</span>
                                <span class="font-medium text-gray-900" x-text="previewDate()"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Bahasa Aktif:</span>
                                <span class="font-medium text-gray-900" x-text="language === 'id' ? 'Bahasa Indonesia' : 'English'"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Security Settings -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                <div class="p-4 border-b border-gray-200 flex items-center gap-3">
                    <div class="p-2 bg-red-100 rounded-lg">
                        <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Keamanan</h3>
                        <p class="text-sm text-gray-500">Pengaturan keamanan akun</p>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-medium text-gray-900">Two-Factor Authentication</p>
                                @if($user->two_factor_confirmed_at)
                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 text-xs font-medium rounded-full bg-gray-100 text-gray-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400 mr-1"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-500">Tambahkan lapisan keamanan ekstra dengan Google Authenticator</p>
                        </div>
                        <a href="{{ route('profile') }}#two-factor" class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium">
                            {{ $user->two_factor_confirmed_at ? 'Kelola' : 'Aktifkan' }}
                        </a>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-900">Keluar dari Perangkat Lain</p>
                            <p class="text-sm text-gray-500">Akhiri seluruh sesi aktif di browser dan perangkat lain</p>
                        </div>
                        <button type="button" onclick="document.getElementById('logoutOtherDevicesModal').classList.remove('hidden')" class="inline-flex items-center px-3 py-1.5 bg-red-50 text-red-700 border border-red-200 rounded-lg hover:bg-red-100 text-sm font-medium whitespace-nowrap">
                            Logout Semua
                        </button>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">Backup Data</p>
                            <p class="text-sm text-gray-500">Unduh backup data sesuai hak akses akun Anda (owner: warung sendiri, admin: global)</p>
                        </div>
                        <a href="{{ route('settings.backup') }}" class="inline-flex items-center px-3 py-1.5 bg-theme-600 text-white rounded-lg hover:bg-theme-700 text-sm font-medium">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                            </svg>
                            Download
                        </a>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">Login Activity</p>
                            <p class="text-sm text-gray-500">Lihat riwayat aktivitas login akun</p>
                        </div>
                        <button type="button" onclick="document.getElementById('loginActivityModal').classList.remove('hidden')" class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 text-sm font-medium">
                            Lihat Log
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Logout Other Devices Modal -->
    <div id="logoutOtherDevicesModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500/75 z-10 transition-opacity" onclick="document.getElementById('logoutOtherDevicesModal').classList.add('hidden')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full relative z-20">
                <form action="{{ route('settings.logout-other-devices') }}" method="POST">
                    @csrf
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 text-center mb-2">Keluar dari Perangkat Lain</h3>
                        <p class="text-sm text-gray-500 text-center mb-4">Semua sesi web lain dan token aplikasi Android akan diakhiri. Masukkan password Anda untuk melanjutkan.</p>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Password Saat Ini <span class="text-red-500">*</span></label>
                            <input type="password" name="current_password" required autocomplete="current-password" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500" placeholder="Masukkan password Anda">
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                        <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-medium">Logout Semua</button>
                        <button type="button" onclick="document.getElementById('logoutOtherDevicesModal').classList.add('hidden')" class="w-full sm:w-auto px-4 py-2 bg-white border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 font-medium mt-2 sm:mt-0">Batal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Login Activity Modal -->
    <div id="loginActivityModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500/75 z-10 transition-opacity" onclick="document.getElementById('loginActivityModal').classList.add('hidden')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full relative z-20">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900">Aktivitas Login</h3>
                        <button type="button" onclick="document.getElementById('loginActivityModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                    <div class="space-y-3 max-h-80 overflow-y-auto">
                        @forelse($loginActivities as $activity)
                        <div class="flex items-start gap-3 p-3 rounded-lg {{ $activity['is_current'] ? 'bg-emerald-50 border border-emerald-200' : 'bg-gray-50' }}">
                            <div class="p-2 rounded-full {{ $activity['is_current'] ? 'bg-theme-100' : 'bg-gray-200' }}">
                                <svg class="w-4 h-4 {{ $activity['is_current'] ? 'text-theme-600' : 'text-gray-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-medium text-gray-900">{{ $activity['device'] }}</p>
                                    @if($activity['is_current'])
                                    <span class="px-2 py-0.5 text-xs font-medium bg-theme-100 text-theme-700 rounded-full">Aktif / Sesi Ini</span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500 mt-0.5">IP: {{ $activity['ip'] }}</p>
                                <p class="text-xs text-gray-400">{{ $activity['last_activity']->diffForHumans() }}</p>
                            </div>
                        </div>
                        @empty
                        <div class="text-center py-8">
                            <p class="text-sm text-gray-500">Belum ada data sesi login yang tercatat.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6">
                    <button type="button" onclick="document.getElementById('loginActivityModal').classList.add('hidden')" class="w-full px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        // Initialize dark mode on page load
        document.addEventListener('DOMContentLoaded', function() {
            if (localStorage.getItem('darkMode') === 'true') {
                document.documentElement.classList.add('dark');
            }
        });
    </script>
    @endpush
</x-layouts.app>