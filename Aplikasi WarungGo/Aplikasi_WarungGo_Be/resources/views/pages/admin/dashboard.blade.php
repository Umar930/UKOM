<x-layouts.app title="Dashboard Admin">
    <!-- Page Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard Admin</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Ringkasan platform WarungGo: pengguna, warung, kategori, satuan, dan metode pembayaran.
            </p>
        </div>

        <div class="inline-flex rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden text-sm">
            <a href="{{ route('dashboard', ['range' => 7]) }}"
               class="px-3 py-2 {{ $range === 7 ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                7 Hari
            </a>
            <a href="{{ route('dashboard', ['range' => 30]) }}"
               class="px-3 py-2 border-l border-gray-200 dark:border-gray-700 {{ $range === 30 ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                30 Hari
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">
        <!-- Total User + rincian role -->
        <div class="h-full bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total User</p>
                    <p class="mt-2 text-2xl xl:text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_users'], 0, ',', '.') }}</p>
                </div>
                <div class="flex h-12 w-12 shrink-0 items-center justify-center bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-6.9 4 4 0 004 6.9z"></path>
                    </svg>
                </div>
            </div>

            <!-- Pecahan per role: tiga kolom kecil agar tetap rapi di card sempit -->
            <div class="mt-3 grid grid-cols-3 gap-1 border-t border-gray-100 dark:border-gray-700 pt-2">
                <div class="text-center">
                    <p class="text-sm font-semibold text-purple-600 dark:text-purple-400 leading-tight">{{ $userBreakdown['owner'] }}</p>
                    <p class="text-[10px] uppercase tracking-wide text-gray-500 dark:text-gray-400 leading-tight">Owner</p>
                </div>
                <div class="text-center border-x border-gray-100 dark:border-gray-700">
                    <p class="text-sm font-semibold text-emerald-600 dark:text-emerald-400 leading-tight">{{ $userBreakdown['kasir'] }}</p>
                    <p class="text-[10px] uppercase tracking-wide text-gray-500 dark:text-gray-400 leading-tight">Kasir</p>
                </div>
                <div class="text-center">
                    <p class="text-sm font-semibold text-blue-600 dark:text-blue-400 leading-tight">{{ $userBreakdown['admin'] }}</p>
                    <p class="text-[10px] uppercase tracking-wide text-gray-500 dark:text-gray-400 leading-tight">Admin</p>
                </div>
            </div>
        </div>

        <x-stat-card title="Total Warung" :value="number_format($stats['total_stores'], 0, ',', '.')"
            icon-bg="bg-purple-100 dark:bg-purple-900/30" icon-color="text-purple-600 dark:text-purple-400">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-5h16l1 5M4 9v10a1 1 0 001 1h14a1 1 0 001-1V9M3 9h18M9 20v-6h6v6"></path>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card title="Total Kategori" :value="number_format($stats['total_categories'], 0, ',', '.')"
            icon-bg="bg-indigo-100 dark:bg-indigo-900/30" icon-color="text-indigo-600 dark:text-indigo-400">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5a2 2 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V5a2 2 0 012-2z"></path>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card title="Total Satuan" :value="number_format($stats['total_units'], 0, ',', '.')"
            icon-bg="bg-cyan-100 dark:bg-cyan-900/30" icon-color="text-cyan-600 dark:text-cyan-400">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l9-3 9 3-9 3-9-3zm0 0v12l9 3 9-3V6"></path>
                </svg>
            </x-slot:icon>
        </x-stat-card>

        <x-stat-card title="Metode Pembayaran" :value="number_format($stats['total_payment_methods'], 0, ',', '.')"
            icon-bg="bg-orange-100 dark:bg-orange-900/30" icon-color="text-orange-600 dark:text-orange-400">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h4m-8 4h18a1 1 0 001-1V6a1 1 0 00-1-1H3a1 1 0 00-1 1v12a1 1 0 001 1z"></path>
                </svg>
            </x-slot:icon>
        </x-stat-card>
    </div>

    <!-- Grafik Pertumbuhan Platform -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Grafik Pertumbuhan Platform</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $range }} hari terakhir &middot; pendaftaran warung baru &amp; user baru</p>
            </div>
            <div class="flex items-center gap-4 text-sm">
                <span class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-300">
                    <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                    {{ $growthTotals['stores'] }} warung baru
                </span>
                <span class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-300">
                    <span class="w-3 h-3 rounded-full bg-blue-500"></span>
                    {{ $growthTotals['users'] }} user baru
                </span>
            </div>
        </div>

        <div class="h-64">
            <canvas id="growthChart"></canvas>
        </div>
    </div>

    <!-- Warung Terbaru & User Terbaru -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-6">
        <!-- Warung Terbaru -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Warung Terbaru</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">5 warung yang baru mendaftar</p>
                </div>
                <a href="{{ route('stores') }}" class="text-sm font-medium text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 whitespace-nowrap">
                    Lihat Semua
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3 min-w-[180px]">Nama Warung</th>
                            <th class="px-6 py-3">Owner</th>
                            <th class="px-6 py-3">Terdaftar</th>
                            <th class="px-6 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($latestStores as $store)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-6 py-3">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $store->store_name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $store->products_count }} produk &middot; {{ $store->transactions_count }} transaksi</p>
                            </td>
                            <td class="px-6 py-3">
                                <p class="text-gray-800 dark:text-gray-200">{{ $store->user->name ?? '-' }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $store->user->email ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                <span data-regional-date="{{ optional($store->created_at)->toIso8601String() }}" data-regional-date-format="date">
                                    {{ optional($store->created_at)->format('d M Y') ?? '-' }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                @if($store->is_active)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">Belum ada warung terdaftar.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- User Terbaru -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">User Terbaru</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">5 user yang baru bergabung</p>
                </div>
                <a href="{{ route('users') }}" class="text-sm font-medium text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 whitespace-nowrap">
                    Lihat Semua
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3 min-w-[180px]">Nama</th>
                            <th class="px-6 py-3">Role</th>
                            <th class="px-6 py-3">Terdaftar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($latestUsers as $latestUser)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-theme-100 dark:bg-theme-900/40 flex items-center justify-center shrink-0">
                                        <span class="text-xs font-semibold text-theme-700 dark:text-theme-300">{{ strtoupper(substr($latestUser->name, 0, 2)) }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-medium text-gray-900 dark:text-white truncate">{{ $latestUser->name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $latestUser->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3">
                                @php
                                    $roleBadge = match ($latestUser->role) {
                                        'owner' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300',
                                        'admin' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                        default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $roleBadge }}">
                                    {{ $latestUser->role ? ucfirst($latestUser->role) : 'User' }}
                                </span>
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                <span data-regional-date="{{ optional($latestUser->created_at)->toIso8601String() }}" data-regional-date-format="date">
                                    {{ optional($latestUser->created_at)->format('d M Y') ?? '-' }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">Belum ada user terdaftar.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Aktivitas Terakhir (audit trail mini) -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Aktivitas Terakhir</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Login/logout, pendaftaran, reset password, dan aksi manajemen platform.
            </p>
        </div>

        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
            @forelse($activities as $activity)
                @php
                    [$color, $kind] = $activity->style();
                    $chip = match ($color) {
                        'emerald' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                        'blue' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                        'amber' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                        'purple' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300',
                        'indigo' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300',
                        'cyan' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-300',
                        'orange' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
                        default => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
                    };
                @endphp
                <li class="px-6 py-3 flex items-start gap-3">
                    <span class="mt-1 inline-flex items-center justify-center w-8 h-8 rounded-full shrink-0 {{ $chip }}">
                        @switch($kind)
                            @case('login')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14M5 12a7 7 0 100-14 7 7 0 000 14z"/></svg>
                                @break
                            @case('logout')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                @break
                            @case('register')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                @break
                            @case('password')
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a4 4 0 11-8 0 4 4 0 018 0zM12 11v6m-9 4h18"/></svg>
                                @break
                            @default
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 21a9 9 0 110-18 9 9 0 010 18z"/></svg>
                        @endswitch
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-gray-900 dark:text-white">
                            <span class="font-medium">{{ $activity->actor_name ?: 'Sistem' }}</span>
                            @if($activity->actor_role)
                                <span class="text-xs text-gray-500 dark:text-gray-400">({{ ucfirst($activity->actor_role) }})</span>
                            @endif
                            <span class="text-gray-600 dark:text-gray-300">— {{ $activity->description }}</span>
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $activity->created_at?->diffForHumans() }}
                            &middot; {{ $activity->appLabel() }}
                            @if($activity->ip_address)
                                &middot; {{ $activity->ip_address }}
                            @endif
                        </p>
                    </div>
                </li>
            @empty
                <li class="px-6 py-10 text-center text-gray-500 dark:text-gray-400">
                    Belum ada aktivitas tercatat.
                </li>
            @endforelse
        </ul>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('growthChart');
            if (!canvas || typeof Chart === 'undefined') return;

            const labels = @json(array_column($growth, 'label'));
            const users = @json(array_column($growth, 'users'));
            const stores = @json(array_column($growth, 'stores'));

            new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Warung Baru',
                            data: stores,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.12)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2,
                            pointBackgroundColor: '#10b981',
                            pointRadius: 3
                        },
                        {
                            label: 'User Baru',
                            data: users,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.12)',
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2,
                            pointBackgroundColor: '#3b82f6',
                            pointRadius: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': ' + context.parsed.y;
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: 'rgba(148, 163, 184, 0.2)' }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        });
    </script>
</x-layouts.app>
