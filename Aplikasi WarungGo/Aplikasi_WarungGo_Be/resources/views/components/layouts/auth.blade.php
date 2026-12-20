<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>{{ $title ?? 'Login' }} - WarungGo Admin</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Cloudflare Turnstile: sambungkan lebih awal agar widget tampil lebih cepat -->
    <link rel="preconnect" href="https://challenges.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://challenges.cloudflare.com">
    
    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Dark Mode Init -->
    <script>
        (function() {
            const darkMode = localStorage.getItem('darkMode') === 'true';
            if (darkMode) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    
    <!-- Dark Mode Styles -->
    <style>
        [x-cloak] { display: none !important; }
        .dark, .dark body { background-color: #0f172a !important; color: #f1f5f9 !important; }
        .dark .bg-white { background-color: #1e293b !important; }
        .dark .bg-gray-100 { background-color: #0f172a !important; }
        .dark .text-gray-900 { color: #f1f5f9 !important; }
        .dark .text-gray-800 { color: #e2e8f0 !important; }
        .dark .text-gray-700 { color: #cbd5e1 !important; }
        .dark .text-gray-600 { color: #94a3b8 !important; }
        .dark .text-gray-500 { color: #64748b !important; }
        .dark .border-gray-200 { border-color: #334155 !important; }
        .dark .border-gray-300 { border-color: #475569 !important; }
        .dark input:not([type="checkbox"]):not([type="radio"]),
        .dark select,
        .dark textarea { 
            background-color: #0f172a !important; 
            color: #f1f5f9 !important; 
            border-color: #475569 !important; 
        }
        .dark input::placeholder { color: #64748b !important; }
        .dark .bg-emerald-50 { background-color: rgba(16, 185, 129, 0.15) !important; }
        .dark .bg-blue-50 { background-color: rgba(59, 130, 246, 0.15) !important; }
        .dark .border-emerald-200 { border-color: rgba(16, 185, 129, 0.3) !important; }
        .dark .border-blue-200 { border-color: rgba(59, 130, 246, 0.3) !important; }
    </style>
</head>
<body class="h-full font-sans antialiased bg-gray-100">
    <div class="min-h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        {{ $slot }}
    </div>

    {{-- Script tambahan dari komponen (mis. indikator kekuatan password) --}}
    @stack('scripts')
</body>
</html>
