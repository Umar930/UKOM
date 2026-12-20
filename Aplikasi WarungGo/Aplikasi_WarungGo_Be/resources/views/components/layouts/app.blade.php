<!DOCTYPE html>
<html lang="id" class="h-full bg-gray-100 dark:bg-gray-900 transition-colors duration-200">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    @php
        $panelName = auth()->check()
            ? 'WarungGo ' . (auth()->user()->role === 'admin' ? 'Admin' : 'Owner')
            : 'WarungGo';
    @endphp
    <title>{{ $title ?? 'Dashboard' }} - {{ $panelName }}</title>
    
    <!-- Alpine.js x-cloak (prevent flash) -->
    <style>
        [x-cloak] { display: none !important; }
        /* Sync pre-Alpine render states */
        html.sidebar-compact [x-show="!sidebarCompact"] { display: none !important; }
        html:not(.sidebar-compact) [x-show="sidebarCompact"] { display: none !important; }
    </style>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Dark Mode Init (prevent flash) -->
    <script>
        (function() {
            const darkMode = localStorage.getItem('darkMode') === 'true';
            if (darkMode) {
                  document.documentElement.classList.add('dark');
              } else {
                  document.documentElement.classList.remove('dark');
              }
            // Theme Color Init
            const themeColor = localStorage.getItem('themeColor') || 'emerald';
            document.documentElement.setAttribute('data-theme', themeColor);
            
            // Sidebar Compact Init
            if (localStorage.getItem('sidebarCompact') === 'true') {
                document.documentElement.classList.add('sidebar-compact');
            }
        })();
        
        // Global Regional Settings
        window.WarungGo = {
            exchangeRate: 16000,
            getLanguage: function() {
                return localStorage.getItem('language') || 'id';
            },
            getCurrency: function() {
                return localStorage.getItem('currency') || 'IDR';
            },
            getTimezone: function() {
                return localStorage.getItem('timezone') || 'Asia/Jakarta';
            },
            formatCurrency: function(amount) {
                const currency = this.getCurrency();
                const value = Number(amount) || 0;
                if (currency === 'USD') {
                    return new Intl.NumberFormat('en-US', {
                        style: 'currency',
                        currency: 'USD',
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(value / this.exchangeRate);
                }
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 0
                }).format(value);
            },
            formatDate: function(dateStr, options = {}) {
                const timezone = this.getTimezone();
                const lang = this.getLanguage();
                const locale = lang === 'id' ? 'id-ID' : 'en-US';
                const date = new Date(dateStr);
                return new Intl.DateTimeFormat(locale, {
                    timeZone: timezone,
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    ...options
                }).format(date);
            },
            formatDateTime: function(dateStr) {
                const timezone = this.getTimezone();
                const lang = this.getLanguage();
                const locale = lang === 'id' ? 'id-ID' : 'en-US';
                const date = new Date(dateStr);
                return new Intl.DateTimeFormat(locale, {
                    timeZone: timezone,
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                }).format(date);
            },
            t: function(key) {
                const lang = this.getLanguage();
                const translations = {
                    'id': {
                        'dashboard': 'Dashboard',
                        'products': 'Produk & Stok',
                        'transactions': 'Transaksi',
                        'reports': 'Laporan Keuangan',
                        'expenses': 'Pengeluaran',
                        'users': 'User Management',
                        'profile': 'Profil',
                        'settings': 'Pengaturan',
                        'logout': 'Keluar',
                        'save': 'Simpan',
                        'cancel': 'Batal',
                        'delete': 'Hapus',
                        'edit': 'Edit',
                        'add': 'Tambah',
                        'search': 'Cari',
                        'total': 'Total',
                        'date': 'Tanggal',
                        'action': 'Aksi',
                        'name': 'Nama',
                        'email': 'Email',
                        'role': 'Role',
                        'status': 'Status',
                        'active': 'Aktif',
                        'inactive': 'Tidak Aktif'
                    },
                    'en': {
                        'dashboard': 'Dashboard',
                        'products': 'Products & Stock',
                        'transactions': 'Transactions',
                        'reports': 'Financial Reports',
                        'expenses': 'Expenses',
                        'users': 'User Management',
                        'profile': 'Profile',
                        'settings': 'Settings',
                        'logout': 'Logout',
                        'save': 'Save',
                        'cancel': 'Cancel',
                        'delete': 'Delete',
                        'edit': 'Edit',
                        'add': 'Add',
                        'search': 'Search',
                        'total': 'Total',
                        'date': 'Date',
                        'action': 'Action',
                        'name': 'Name',
                        'email': 'Email',
                        'role': 'Role',
                        'status': 'Status',
                        'active': 'Active',
                        'inactive': 'Inactive'
                    }
                };
                return translations[lang]?.[key] || translations['id'][key] || key;
            }
        };
    </script>
    
    <!-- Theme Color Styles -->
    <style>
        /* Theme Color Variables */
        :root {
            --theme-50: 236, 253, 245;
            --theme-100: 209, 250, 229;
            --theme-200: 167, 243, 208;
            --theme-500: 16, 185, 129;
            --theme-600: 5, 150, 105;
            --theme-700: 4, 120, 87;
        }
        [data-theme="emerald"] {
            --theme-50: 236, 253, 245;
            --theme-100: 209, 250, 229;
            --theme-200: 167, 243, 208;
            --theme-500: 16, 185, 129;
            --theme-600: 5, 150, 105;
            --theme-700: 4, 120, 87;
        }
        [data-theme="blue"] {
            --theme-50: 239, 246, 255;
            --theme-100: 219, 234, 254;
            --theme-200: 191, 219, 254;
            --theme-500: 59, 130, 246;
            --theme-600: 37, 99, 235;
            --theme-700: 29, 78, 216;
        }
        [data-theme="purple"] {
            --theme-50: 250, 245, 255;
            --theme-100: 243, 232, 255;
            --theme-200: 233, 213, 255;
            --theme-500: 168, 85, 247;
            --theme-600: 147, 51, 234;
            --theme-700: 126, 34, 206;
        }
        [data-theme="rose"] {
            --theme-50: 255, 241, 242;
            --theme-100: 255, 228, 230;
            --theme-200: 254, 205, 211;
            --theme-500: 244, 63, 94;
            --theme-600: 225, 29, 72;
            --theme-700: 190, 18, 60;
        }
        [data-theme="amber"] {
            --theme-50: 255, 251, 235;
            --theme-100: 254, 243, 199;
            --theme-200: 253, 230, 138;
            --theme-500: 245, 158, 11;
            --theme-600: 217, 119, 6;
            --theme-700: 180, 83, 9;
        }

        /* Apply theme color to key elements */
        .bg-theme-50 { background-color: rgb(var(--theme-50)) !important; }
        .bg-theme-100 { background-color: rgb(var(--theme-100)) !important; }
        .bg-theme-500 { background-color: rgb(var(--theme-500)) !important; }
        .bg-theme-600 { background-color: rgb(var(--theme-600)) !important; }
        .bg-theme-900 { background-color: rgb(var(--theme-700)) !important; }
        .hover\:bg-theme-50:hover { background-color: rgb(var(--theme-50)) !important; }
        .hover\:bg-theme-100:hover { background-color: rgb(var(--theme-100)) !important; }
        .hover\:bg-theme-700:hover { background-color: rgb(var(--theme-700)) !important; }
        .hover\:bg-theme-900:hover { background-color: rgb(var(--theme-700)) !important; }
        .text-theme-500 { color: rgb(var(--theme-500)) !important; }
        .text-theme-600 { color: rgb(var(--theme-600)) !important; }
        .text-theme-700 { color: rgb(var(--theme-700)) !important; }
        .text-theme-900 { color: rgb(var(--theme-700)) !important; }
        .hover\:text-theme-500:hover { color: rgb(var(--theme-500)) !important; }
        .hover\:text-theme-600:hover { color: rgb(var(--theme-600)) !important; }
        .border-theme-200 { border-color: rgb(var(--theme-200)) !important; }
        .border-theme-500 { border-color: rgb(var(--theme-500)) !important; }
        .ring-theme-200 { --tw-ring-color: rgb(var(--theme-200)) !important; }
        .ring-theme-500 { --tw-ring-color: rgb(var(--theme-500)) !important; }

        /* Warna tema tetap terbaca di mode gelap */
        html.dark .bg-theme-50 { background-color: rgba(var(--theme-500), 0.12) !important; }
        html.dark .bg-theme-100 { background-color: rgba(var(--theme-500), 0.2) !important; }
        html.dark .text-theme-500 { color: rgb(var(--theme-200)) !important; }
        html.dark .text-theme-600, html.dark .text-theme-700, html.dark .text-theme-900 { color: rgb(var(--theme-200)) !important; }
        
        /* Override emerald classes with theme color */
        .sidebar-link.active { 
            background-color: rgba(var(--theme-500), 0.1) !important; 
            color: rgb(var(--theme-600)) !important; 
        }
        .sidebar-link:hover { 
            background-color: rgba(var(--theme-500), 0.12) !important; 
            color: rgb(var(--theme-600)) !important;
        }
        .sidebar-link:hover svg { color: currentColor; }
        
        /* Primary buttons */
        button.bg-emerald-600, a.bg-emerald-600, .btn-primary {
            background-color: rgb(var(--theme-600)) !important;
        }
        button.bg-emerald-600:hover, a.bg-emerald-600:hover, .btn-primary:hover {
            background-color: rgb(var(--theme-700)) !important;
        }
        
        /* Logo background */
        .logo-bg {
            background-color: rgb(var(--theme-600)) !important;
        }
        html.dark .logo-bg {
            background-color: rgb(var(--theme-600)) !important;
        }
        
        /* Focus rings */
        .focus\:ring-emerald-500:focus {
            --tw-ring-color: rgb(var(--theme-500)) !important;
        }
        
        /* Accent colors */
        .text-emerald-600 { color: rgb(var(--theme-600)) !important; }
        .text-emerald-700 { color: rgb(var(--theme-700)) !important; }
        .bg-emerald-100 { background-color: rgba(var(--theme-500), 0.15) !important; }
        .bg-emerald-50 { background-color: rgba(var(--theme-500), 0.08) !important; }
        .border-emerald-200 { border-color: rgba(var(--theme-500), 0.25) !important; }
        .ring-emerald-200 { --tw-ring-color: rgba(var(--theme-500), 0.25) !important; }
    </style>
    
    <!-- Dark Mode Styles handled by Tailwind -->
    <style>
        /* Anti-flicker for sidebar compact */
        @media (min-width: 1024px) {
            html:not(.sidebar-compact) .desktop-sidebar { width: 18rem !important; }
            html:not(.sidebar-compact) .main-content { padding-left: 18rem !important; }
            html.sidebar-compact .desktop-sidebar { width: 5rem !important; }
            html.sidebar-compact .main-content { padding-left: 5rem !important; }
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-gray-900 bg-gray-100 dark:bg-gray-900 dark:text-gray-100">
    <div x-data="{ sidebarOpen: false, sidebarCompact: localStorage.getItem('sidebarCompact') === 'true' }" @sidebar-compact-toggled.window="sidebarCompact = $event.detail" class="min-h-full">
        <!-- Mobile sidebar backdrop -->
        <div 
            x-show="sidebarOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-sm lg:hidden"
            @click="sidebarOpen = false"
        ></div>
        
        <!-- Mobile Sidebar -->
        <div 
            x-show="sidebarOpen"
            x-cloak
            x-transition:enter="transition ease-in-out duration-300 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in-out duration-300 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 z-50 w-72 bg-white dark:bg-gray-800 shadow-xl lg:hidden"
        >
            @include('layouts.partials.sidebar')
        </div>
        
        <!-- Desktop Sidebar -->
        <div class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:flex-col transition-[width] duration-300 desktop-sidebar" :class="sidebarCompact ? 'w-20' : 'w-72'">
            <div class="flex grow flex-col gap-y-5 overflow-y-auto border-r border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                @include('layouts.partials.sidebar')
            </div>
        </div>

        <!-- Main Content -->
        <div class="transition-[padding] duration-300 main-content flex flex-col min-h-screen" :class="sidebarCompact ? 'lg:pl-20' : 'lg:pl-72'">
            <!-- Topbar -->
            @include('layouts.partials.topbar')
            
            <!-- Page Content -->
            <main class="py-6">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
    
    <!-- Theme Color Change Listener -->
    <script>
        window.addEventListener('darkmode-toggled', function(e) {
            localStorage.setItem('darkMode', e.detail);
            if (e.detail) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        });
        window.addEventListener('theme-color-changed', function(e) {
            document.documentElement.setAttribute('data-theme', e.detail);
        });
        window.addEventListener('sidebar-compact-toggled', function(e) {
            localStorage.setItem('sidebarCompact', e.detail);
            if (e.detail) {
                document.documentElement.classList.add('sidebar-compact');
            } else {
                document.documentElement.classList.remove('sidebar-compact');
            }
        });
    </script>
    
    @stack('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('notificationPolling', () => ({
                unreadCount: 0,
                loading: false,

                init() {
                    this.fetchData();
                    // Poll every 10 seconds
                    setInterval(() => {
                        this.fetchData();
                    }, 10000);
                },

                async fetchData() {
                    try {
                        const response = await fetch('{{ route('notifications.latest') }}', {
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        
                        if (response.ok) {
                            const data = await response.json();
                            
                            // If count increased, show toast or update UI softly
                            if (data.unreadCount > this.unreadCount && this.unreadCount > 0) {
                                // show toast natively or custom if needed
                                console.log('New notification arrived: ', data.raw_first?.title);
                            }
                            
                            this.unreadCount = data.unreadCount;
                            
                            // Let the topbar handle DOM update if the element exists
                            const notifContainer = document.getElementById('notif-content-polling');
                            if(notifContainer) {
                                notifContainer.innerHTML = data.html;
                            }
                            
                            // Update badge
                            const badgeEles = document.querySelectorAll('.notif-badge-polling');
                            badgeEles.forEach(badge => {
                                badge.textContent = this.unreadCount > 99 ? '99+' : this.unreadCount;
                                if(this.unreadCount > 0) {
                                    badge.classList.remove('hidden');
                                } else {
                                    badge.classList.add('hidden');
                                }
                            });
                        }
                    } catch (error) {
                        console.error('Error polling notifications:', error);
                    }
                }
            }))
        })
    </script>
</body>
</html>




