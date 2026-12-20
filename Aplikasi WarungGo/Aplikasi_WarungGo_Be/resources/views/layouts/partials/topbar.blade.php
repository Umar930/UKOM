<header class="sticky top-0 z-30 flex items-center justify-between h-16 px-4 bg-white border-b border-gray-100 sm:px-6 lg:px-8 dark:bg-gray-800 dark:border-gray-700 transition-colors duration-200">
        <!-- Left side (Mobile Menu & Content) -->
    <div class="flex items-center gap-4">
        <button @click="sidebarOpen = true" class="p-2 -ml-2 text-gray-400 bg-white rounded-xl lg:hidden hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700 focus:outline-none">
            <span class="sr-only">Buka sidebar</span>
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white hidden lg:block">{{ $title ?? 'Dashboard' }}</h1>
    </div>

        <!-- Search Bar -->
    <div class="flex-1 max-w-lg px-4 hidden md:block">
        <div class="relative">
            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                <svg class="w-5 h-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                </svg>
            </div>
            <input type="text" name="search" class="block w-full py-2 pl-11 pr-3 text-sm leading-5 text-gray-900 placeholder-gray-500 bg-gray-50 border border-transparent rounded-xl dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-theme-500 focus:border-transparent transition-colors" placeholder="Cari {{ strtolower($title ?? 'data') }}..." value="{{ request('search') }}" />
        </div>
    </div>

    <!-- Right side -->
    <div class="flex items-center gap-3 sm:gap-5">
        
        <!-- Toggle Dark Mode -->
        <button type="button" x-data="{
            darkMode: false,
            init() {
                this.darkMode = document.documentElement.classList.contains('dark');
                window.addEventListener('darkmode-toggled', (e) => {
                    if (e.detail !== this.darkMode) {
                        this.darkMode = e.detail;
                    }
                });
            },
            toggle() {
                this.darkMode = !this.darkMode;
                localStorage.setItem('darkMode', this.darkMode);
                if (this.darkMode) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                window.dispatchEvent(new CustomEvent('darkmode-toggled', { detail: this.darkMode }));
            }
        }" @click="toggle()" class="p-2 text-gray-400 hover:text-theme-500 hover:bg-gray-50 dark:hover:bg-gray-700 rounded-xl transition-colors">
            <svg x-show="!darkMode" x-cloak class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
            </svg>
            <svg x-show="darkMode" x-cloak class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
        </button>

        <!-- Notification Components -->
        <div class="relative" x-data="{ ...notificationPolling(), showNotif: false }" @click.outside="showNotif = false">
                            <button type="button" @click="showNotif = !showNotif" class="relative p-2 text-gray-400 hover:text-theme-500 hover:bg-theme-50 rounded-xl transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-theme-500 focus:ring-offset-2">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>
                    
                    <!-- Notification Badge (Updated from Polling) -->
                    <span 
                        x-show="unreadCount > 0"
                        x-text="unreadCount > 99 ? '99+' : unreadCount"
                        x-cloak
                        class="notif-badge-polling absolute top-1.5 right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold text-white shadow-sm ring-2 ring-white"
                    >
                    </span>
                </button>

                <!-- Notifications Dropdown -->
                <div x-show="showNotif" x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 translate-y-1"
                    class="absolute right-0 top-full mt-3 w-80 max-w-[320px] bg-white rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden z-50 transform origin-top-right mb-4 pb-4">
                    
                    <!-- Header -->
                    <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 flex justify-between items-center">
                        <h3 class="font-semibold text-gray-800 dark:text-gray-200">Notifikasi</h3>
                        <div class="flex items-center gap-2">
                            <span 
                                x-show="unreadCount > 0"
                                x-cloak
                                x-text="unreadCount + ' Baru'"
                                class="notif-badge-text-polling px-2 py-1 bg-theme-100 text-theme-600 text-[10px] font-bold rounded-lg"
                            >
                            </span>
                        </div>
                    </div>

                    <!-- Notification List (Injected via JS Polling) -->
                    <div id="notif-content-polling" class="max-h-[60vh] md:max-h-[400px] overflow-y-auto custom-scrollbar">
                        <!-- Content loaded dynamically here from NotificationController::latest() -->
                    </div>

                    <!-- Footer -->
                    <div class="p-3 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 text-center">
                        <div class="grid grid-cols-2 gap-2">
                            <form action="{{ route('notifications.markAllRead') }}" method="POST" class="w-full">
                                @csrf
                                <button type="submit" class="w-full px-3 py-2 text-xs font-medium text-gray-600 dark:text-gray-300 hover:text-theme-600 dark:hover:text-theme-500 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 hover:border-theme-200 dark:hover:border-theme-500 rounded-xl transition-colors">
                                    Bersihkan
                                </button>
                            </form>
                            <a href="{{ route('notifications.index') }}" class="w-full px-3 py-2 text-xs font-medium text-white hover:bg-theme-700 bg-theme-600 rounded-xl transition-colors inline-flex justify-center items-center gap-1">
                                Lihat Semua
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        <!-- Divider -->
        <div class="hidden sm:block w-px h-6 bg-gray-200 dark:bg-gray-700"></div>

        <!-- Profile Dropdown -->
        <div class="relative" x-data="{ showProfile: false }" @click.outside="showProfile = false">
            <button type="button" @click="showProfile = !showProfile" class="flex items-center gap-3 p-1 rounded-xl transition-colors hover:bg-gray-50 dark:hover:bg-gray-700 border border-transparent hover:border-gray-100 dark:hover:border-gray-600">
                <div class="relative">
                    @if(auth()->user()->profile_photo)
                        <img src="{{ asset('storage/' . auth()->user()->profile_photo) }}" alt="Profile" class="w-9 h-9 rounded-full object-cover border-2 border-white dark:border-gray-800 shadow-sm" />
                    @else
                        <div class="w-9 h-9 rounded-full bg-theme-100 text-theme-600 dark:bg-theme-900/30 dark:text-theme-500 border-2 border-white dark:border-gray-800 shadow-sm flex items-center justify-center text-sm font-bold uppercase">
                            {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
                        </div>
                    @endif
                    <div class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-green-500 border-2 border-white dark:border-gray-800 rounded-full"></div>
                </div>
                
                <div class="hidden md:block text-left mr-1">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200 line-clamp-1 max-w-[120px]">
                        {{ auth()->user()->name ?? 'User' }}
                    </p>
                    <p class="text-xs font-medium text-theme-600 dark:text-theme-500 capitalize">
                        {{ auth()->user()->role ?? 'admin' }}
                    </p>
                </div>
                
                <svg class="hidden md:block w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <!-- Dropdown Menu -->
            <div x-show="showProfile" x-cloak
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-1"
                class="absolute right-0 top-full mt-2 w-56 bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-100 dark:border-gray-700 overflow-hidden z-50 transform origin-top-right">
                
                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50 md:hidden">
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200 truncate">{{ auth()->user()->name ?? 'User' }}</p>
                    <p class="text-xs font-medium text-theme-600 dark:text-theme-500 capitalize">{{ auth()->user()->role ?? 'admin' }}</p>
                </div>

                <div class="p-2">
                    <a href="{{ route('profile') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-theme-600 dark:hover:text-theme-500 hover:bg-theme-50 dark:hover:bg-theme-900/30 rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        Profil Saya
                    </a>
                        @if(auth()->user()->role === 'admin')
                        <a href="{{ route('settings') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-medium text-gray-600 dark:text-gray-300 hover:text-theme-600 dark:hover:text-theme-500 hover:bg-theme-50 dark:hover:bg-theme-900/30 rounded-xl transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            Pengaturan
                        </a>
                        @endif
                    
                </div>

                <div class="p-2 border-t border-gray-100 dark:border-gray-700">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center gap-3 w-full px-3 py-2 text-sm font-medium text-red-600 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-500/10 rounded-xl transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>





