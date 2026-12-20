@php
    $role = auth()->user()->role ?? null;
    $isAdmin = $role === 'admin';
    $isOwner = $role === 'owner';
@endphp

<div class="flex h-full flex-col">
    <!-- Logo -->
    <div class="flex h-16 shrink-0 items-center px-6 border-b border-gray-200 dark:border-gray-700" :class="sidebarCompact ? 'justify-center px-3' : 'justify-between'">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 bg-emerald-600 logo-bg rounded-xl cursor-pointer transition-colors hover:bg-emerald-700" @click="$dispatch('sidebar-compact-toggled', false)" x-show="sidebarCompact" x-cloak title="Expand Sidebar">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </div>
            <div class="flex items-center justify-center w-10 h-10 bg-emerald-600 logo-bg rounded-xl" x-show="!sidebarCompact" x-cloak>
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
            <div x-show="!sidebarCompact" x-cloak>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white">WarungGo</h1>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $isAdmin ? 'Panel Admin' : 'Panel Owner' }}</p>
            </div>
        </div>

        <!-- Desktop Compact Toggle Button (Garis 3) -->
        <button 
            type="button" 
            @click="$dispatch('sidebar-compact-toggled', true)"
            class="hidden lg:block text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors ml-2"
            x-show="!sidebarCompact" x-cloak
            title="Compact Sidebar"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        <!-- Mobile Close Button -->
        <button 
            type="button" 
            @click="sidebarOpen = false" 
            class="lg:hidden text-gray-400 hover:text-theme-600 ml-2"
        >
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>
    
    <!-- Navigation -->
    <nav class="flex-1 py-6 space-y-1 overflow-y-auto scrollbar-thin" :class="sidebarCompact ? 'px-2' : 'px-4'">
        <p x-show="!sidebarCompact" x-cloak class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Menu Utama</p>
        
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') || request()->routeIs('admin.dashboard') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Dashboard' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Dashboard</span>
        </a>

        @if($isOwner)
        <a href="{{ route('products') }}" class="sidebar-link {{ request()->routeIs('products') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Produk & Stok' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Produk & Stok</span>
        </a>
        
        <a href="{{ route('transactions') }}" class="sidebar-link {{ request()->routeIs('transactions') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Transaksi' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Transaksi</span>
        </a>
        
        <a href="{{ route('reports') }}" class="sidebar-link {{ request()->routeIs('reports') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Laporan Keuangan' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Laporan Keuangan</span>
        </a>
        
        <a href="{{ route('expenses') }}" class="sidebar-link {{ request()->routeIs('expenses') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Pengeluaran' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Pengeluaran</span>
        </a>
        @endif

        @if($isAdmin)
        <p x-show="!sidebarCompact" x-cloak class="px-4 pt-6 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Manajemen Platform</p>
        <div x-show="sidebarCompact" x-cloak class="pt-4 border-t border-gray-200 dark:border-gray-700 mt-4"></div>

        <a href="{{ route('users') }}" class="sidebar-link {{ request()->routeIs('users') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'User Management' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>User Management</span>
        </a>

        <a href="{{ route('stores') }}" class="sidebar-link {{ request()->routeIs('stores*') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Store Management' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-5h16l1 5M4 9v10a1 1 0 001 1h14a1 1 0 001-1V9M3 9h18M9 20v-6h6v6"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Store Management</span>
        </a>

        <a href="{{ route('categories') }}" class="sidebar-link {{ request()->routeIs('categories') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Category Management' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5a2 2 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V5a2 2 0 012-2z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Category Management</span>
        </a>

        <a href="{{ route('units') }}" class="sidebar-link {{ request()->routeIs('units') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Unit Management' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l9-3 9 3-9 3-9-3zm0 0v12l9 3 9-3V6"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Unit Management</span>
        </a>

        <a href="{{ route('payment-methods') }}" class="sidebar-link {{ request()->routeIs('payment-methods*') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Payment Method Management' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h4m-8 4h18a1 1 0 001-1V6a1 1 0 00-1-1H3a1 1 0 00-1 1v12a1 1 0 001 1z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Payment Method Management</span>
        </a>
        @endif

        <p x-show="!sidebarCompact" x-cloak class="px-4 pt-6 text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Pengaturan</p>
        <div x-show="sidebarCompact" x-cloak class="pt-4 border-t border-gray-200 dark:border-gray-700 mt-4"></div>

        <a href="{{ route('profile') }}" class="sidebar-link {{ request()->routeIs('profile') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Profil' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Profil</span>
        </a>

        <a href="{{ route('notifications.index') }}" class="sidebar-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Notifikasi' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Notifikasi</span>
        </a>

        <a href="{{ route('settings') }}" class="sidebar-link {{ request()->routeIs('settings') ? 'active' : '' }}" :class="sidebarCompact ? 'justify-center px-2' : ''" :title="sidebarCompact ? 'Settings' : ''">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            <span x-show="!sidebarCompact" x-cloak>Settings</span>
        </a>
    </nav>

    <!-- User Info -->
    <div class="border-t border-gray-200 dark:border-gray-700" :class="sidebarCompact ? 'p-2' : 'p-4'">
        <div class="flex items-center gap-3" :class="sidebarCompact ? 'justify-center px-0' : 'px-2'">
            @if(auth()->user()->profile_photo)
            <img src="{{ asset('storage/' . auth()->user()->profile_photo) }}" alt="{{ auth()->user()->name }}" class="rounded-full object-cover ring-2 ring-emerald-200 dark:ring-emerald-900/30 w-10 h-10" :class="sidebarCompact ? 'w-8 h-8' : 'w-10 h-10'">
            @else
            <div class="rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center w-10 h-10" :class="sidebarCompact ? 'w-8 h-8' : 'w-10 h-10'">
                <span class="text-emerald-700 dark:text-emerald-500 font-semibold" :class="sidebarCompact ? 'text-xs' : 'text-sm'">{{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 2)) : 'AU' }}</span>
            </div>
            @endif
            <div class="flex-1 min-w-0" x-show="!sidebarCompact" x-cloak>
                <p class="text-sm font-medium text-gray-900 dark:text-gray-200 truncate">{{ auth()->user()->name ?? 'User' }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ auth()->user()->email ?? 'email@example.com' }}</p>
            </div>
            <form action="{{ route('logout') }}" method="POST" x-show="!sidebarCompact" x-cloak>
                @csrf
                <button type="submit" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" title="Logout">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>
