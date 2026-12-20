<!DOCTYPE html>
<html lang="id" class="h-full bg-gray-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>{{ $title ?? 'Dashboard' }} - WarungGo Admin</title>
    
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
            }
        })();
    </script>
    
    <!-- Dark Mode Styles - Comprehensive -->
    <style>
        /* Base */
        .dark, .dark body { background-color: #0f172a !important; color: #f1f5f9 !important; }
        .dark html { background-color: #0f172a !important; }
        
        /* Backgrounds */
        .dark .bg-white { background-color: #1e293b !important; }
        .dark .bg-gray-50 { background-color: #334155 !important; }
        .dark .bg-gray-100 { background-color: #1e293b !important; }
        .dark .bg-gray-200 { background-color: #334155 !important; }
        
        /* Text Colors */
        .dark .text-gray-900 { color: #f1f5f9 !important; }
        .dark .text-gray-800 { color: #e2e8f0 !important; }
        .dark .text-gray-700 { color: #cbd5e1 !important; }
        .dark .text-gray-600 { color: #94a3b8 !important; }
        .dark .text-gray-500 { color: #64748b !important; }
        .dark .text-gray-400 { color: #94a3b8 !important; }
        
        /* Borders */
        .dark .border-gray-100 { border-color: #334155 !important; }
        .dark .border-gray-200 { border-color: #334155 !important; }
        .dark .border-gray-300 { border-color: #475569 !important; }
        .dark .divide-gray-200 > :not([hidden]) ~ :not([hidden]) { border-color: #334155 !important; }
        
        /* Forms */
        .dark input:not([type="checkbox"]):not([type="radio"]),
        .dark select,
        .dark textarea { 
            background-color: #0f172a !important; 
            color: #f1f5f9 !important; 
            border-color: #475569 !important; 
        }
        .dark input::placeholder,
        .dark textarea::placeholder { color: #64748b !important; }
        .dark input:focus, .dark select:focus, .dark textarea:focus {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2) !important;
        }
        
        /* Tables */
        .dark table { background-color: #1e293b !important; }
        .dark table thead { background-color: #334155 !important; }
        .dark table thead th { color: #94a3b8 !important; }
        .dark table tbody { background-color: #1e293b !important; }
        .dark table tbody tr { background-color: #1e293b !important; }
        .dark table tbody tr:hover { background-color: #334155 !important; }
        .dark table tbody td { color: #e2e8f0 !important; border-color: #334155 !important; }
        
        /* Hover States */
        .dark .hover\:bg-gray-50:hover { background-color: #334155 !important; }
        .dark .hover\:bg-gray-100:hover { background-color: #475569 !important; }
        
        /* Cards & Panels */
        .dark .shadow-sm { box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.3) !important; }
        .dark .shadow { box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.3), 0 1px 2px -1px rgba(0, 0, 0, 0.3) !important; }
        .dark .shadow-lg { box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3), 0 4px 6px -4px rgba(0, 0, 0, 0.3) !important; }
        .dark .shadow-xl { box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.3) !important; }
        
        /* Colored Backgrounds (Stats Cards) */
        .dark .bg-emerald-50 { background-color: rgba(16, 185, 129, 0.15) !important; }
        .dark .bg-emerald-100 { background-color: rgba(16, 185, 129, 0.2) !important; }
        .dark .bg-blue-50 { background-color: rgba(59, 130, 246, 0.15) !important; }
        .dark .bg-blue-100 { background-color: rgba(59, 130, 246, 0.2) !important; }
        .dark .bg-red-50 { background-color: rgba(239, 68, 68, 0.15) !important; }
        .dark .bg-red-100 { background-color: rgba(239, 68, 68, 0.2) !important; }
        .dark .bg-amber-50 { background-color: rgba(245, 158, 11, 0.15) !important; }
        .dark .bg-amber-100 { background-color: rgba(245, 158, 11, 0.2) !important; }
        .dark .bg-orange-50 { background-color: rgba(249, 115, 22, 0.15) !important; }
        .dark .bg-orange-100 { background-color: rgba(249, 115, 22, 0.2) !important; }
        .dark .bg-purple-50 { background-color: rgba(168, 85, 247, 0.15) !important; }
        .dark .bg-purple-100 { background-color: rgba(168, 85, 247, 0.2) !important; }
        .dark .bg-green-50 { background-color: rgba(34, 197, 94, 0.15) !important; }
        .dark .bg-green-100 { background-color: rgba(34, 197, 94, 0.2) !important; }
        .dark .bg-yellow-50 { background-color: rgba(234, 179, 8, 0.15) !important; }
        .dark .bg-yellow-100 { background-color: rgba(234, 179, 8, 0.2) !important; }
        .dark .bg-indigo-50 { background-color: rgba(99, 102, 241, 0.15) !important; }
        .dark .bg-indigo-100 { background-color: rgba(99, 102, 241, 0.2) !important; }
        
        /* Colored Borders */
        .dark .border-emerald-200 { border-color: rgba(16, 185, 129, 0.3) !important; }
        .dark .border-blue-200 { border-color: rgba(59, 130, 246, 0.3) !important; }
        .dark .border-red-200 { border-color: rgba(239, 68, 68, 0.3) !important; }
        .dark .border-amber-200 { border-color: rgba(245, 158, 11, 0.3) !important; }
        .dark .border-orange-200 { border-color: rgba(249, 115, 22, 0.3) !important; }
        .dark .border-purple-200 { border-color: rgba(168, 85, 247, 0.3) !important; }
        .dark .border-green-200 { border-color: rgba(34, 197, 94, 0.3) !important; }
        
        /* Modals */
        .dark .bg-gray-500\/75 { background-color: rgba(0, 0, 0, 0.75) !important; }
        
        /* Sidebar */
        .dark .sidebar-link { color: #94a3b8 !important; }
        .dark .sidebar-link:hover { background-color: #334155 !important; color: #f1f5f9 !important; }
        .dark .sidebar-link.active { background-color: rgba(16, 185, 129, 0.15) !important; color: #10b981 !important; }
        
        /* Dropdowns & Menus */
        .dark [x-show] .bg-white { background-color: #1e293b !important; }
        
        /* Pagination */
        .dark nav[role="navigation"] span, 
        .dark nav[role="navigation"] a { 
            background-color: #1e293b !important; 
            border-color: #334155 !important;
            color: #94a3b8 !important;
        }
        .dark nav[role="navigation"] a:hover { background-color: #334155 !important; }
        .dark nav[role="navigation"] span[aria-current="page"] span { 
            background-color: #10b981 !important; 
            color: white !important;
        }
        
        /* Scrollbar */
        .dark ::-webkit-scrollbar { width: 8px; height: 8px; }
        .dark ::-webkit-scrollbar-track { background: #1e293b; }
        .dark ::-webkit-scrollbar-thumb { background: #475569; border-radius: 4px; }
        .dark ::-webkit-scrollbar-thumb:hover { background: #64748b; }
    </style>
</head>
<body class="h-full font-sans antialiased">
    <div x-data="{ sidebarOpen: false }" class="min-h-full">
        <!-- Mobile sidebar backdrop -->
        <div 
            x-show="sidebarOpen" 
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-40 bg-gray-900/50 backdrop-blur-sm lg:hidden"
            @click="sidebarOpen = false"
            style="display: none;"
        ></div>
        
        <!-- Mobile Sidebar -->
        <div 
            x-show="sidebarOpen"
            x-transition:enter="transition ease-in-out duration-300 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in-out duration-300 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 z-50 w-72 bg-white shadow-xl lg:hidden"
            style="display: none;"
        >
            @include('layouts.partials.sidebar')
        </div>
        
        <!-- Desktop Sidebar -->
        <div class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-72 lg:flex-col">
            <div class="flex grow flex-col gap-y-5 overflow-y-auto border-r border-gray-200 bg-white">
                @include('layouts.partials.sidebar')
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="lg:pl-72">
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
    
    @stack('scripts')
</body>
</html>
