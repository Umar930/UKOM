<x-layouts.app title="Dashboard">
    <!-- Session Alerts -->
    @if(session('error'))
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif
    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Selamat datang kembali, {{ auth()->user()->name }}! Berikut ringkasan bisnis Anda.</p>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4 mb-8">
        <!-- Total Revenue -->
        <x-stat-card 
            title="Pendapatan Hari Ini"
            value="Rp {{ number_format($stats['today_revenue'], 0, ',', '.') }}"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </x-slot>
        </x-stat-card>

        <!-- Total Transactions -->
        <x-stat-card 
            title="Transaksi Hari Ini"
            value="{{ $stats['today_transactions'] }}"
            iconBg="bg-blue-100"
            iconColor="text-blue-600"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                </svg>
            </x-slot>
        </x-stat-card>

        <!-- Total Products -->
        <x-stat-card 
            title="Total Produk"
            value="{{ $stats['total_products'] }}"
            change="produk"
            changeType="neutral"
            iconBg="bg-purple-100"
            iconColor="text-purple-600"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </x-slot>
        </x-stat-card>

        <!-- Low Stock Alerts -->
        <x-stat-card 
            title="Stok Rendah"
            value="{{ $stats['low_stock_count'] }}"
            change="perlu restok"
            changeType="{{ $stats['low_stock_count'] > 0 ? 'negative' : 'neutral' }}"
            iconBg="bg-amber-100"
            iconColor="text-amber-600"
        >
            <x-slot name="icon">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </x-slot>
        </x-stat-card>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 mb-8">
        <!-- Sales Trend Chart -->
        <x-card>
            <x-slot name="header">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Grafik Penjualan</h3>
                        <p class="text-sm text-gray-500">7 hari terakhir</p>
                    </div>
                </div>
            </x-slot>
            
            <!-- Chart -->
            <div class="h-64 relative">
                <canvas id="salesTrendChart"></canvas>
            </div>
        </x-card>

        <!-- Best Selling Products -->
        <x-card>
            <x-slot name="header">
                <div class="flex items-center">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Produk Terlaris</h3>
                        <p class="text-sm text-gray-500">Bulan ini</p>
                    </div>
                </div>
            </x-slot>
            
            @if($bestProducts->count() > 0)
                <div class="space-y-4">
                    @foreach($bestProducts as $index => $product)
                        <div class="flex items-center justify-between gap-3 p-3 bg-gray-50 rounded-lg">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="w-8 h-8 shrink-0 flex items-center justify-center rounded-full text-sm font-bold
                                    {{ $index === 0 ? 'bg-yellow-100 text-yellow-700' : ($index === 1 ? 'bg-gray-200 text-gray-700' : ($index === 2 ? 'bg-orange-100 text-orange-700' : 'bg-gray-100 text-gray-600')) }}">
                                    {{ $index + 1 }}
                                </span>

                                @if($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-12 h-12 shrink-0 rounded-lg object-cover">
                                @else
                                    <div class="w-12 h-12 shrink-0 rounded-lg bg-gray-100 flex items-center justify-center">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 truncate">{{ $product->name }}</p>
                                    <p class="text-sm text-gray-500">Rp {{ number_format($product->total_revenue, 0, ',', '.') }}</p>
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-bold text-gray-900">{{ \App\Support\Format::qty($product->total_sold) }} {{ $product->unit_symbol ?: 'pcs' }}</p>
                                <p class="text-xs text-gray-500">terjual</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-12 flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <p class="text-gray-500 font-medium">Belum ada produk terlaris</p>
                    <p class="text-sm text-gray-400 mt-1">Data akan muncul setelah ada transaksi</p>
                </div>
            @endif
        </x-card>
    </div>

    <!-- Bottom Row -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Recent Transactions -->
        <x-card>
            <x-slot name="header">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Transaksi Terbaru</h3>
                        <p class="text-sm text-gray-500">10 transaksi terakhir</p>
                    </div>
                    <a href="{{ route('transactions') }}" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium">
                        Lihat Semua
                    </a>
                </div>
            </x-slot>
            
            @if($recentTransactions->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="py-2 text-left text-xs font-medium text-gray-500 uppercase">Invoice</th>
                                <th class="py-2 text-left text-xs font-medium text-gray-500 uppercase">Kasir</th>
                                <th class="py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($recentTransactions as $transaction)
                                <tr class="hover:bg-gray-50">
                                    <td class="py-3">
                                        <p class="font-mono text-sm text-gray-900">{{ $transaction->invoice_code }}</p>
                                        <p class="text-xs text-gray-500" data-regional-date="{{ $transaction->transaction_date->toIso8601String() }}" data-regional-date-format="datetime">{{ $transaction->transaction_date->format('d M Y H:i') }}</p>
                                    </td>
                                    <td class="py-3">
                                        <p class="text-sm text-gray-900">{{ $transaction->user->name ?? '-' }}</p>
                                        <p class="text-xs text-gray-500">{{ $transaction->paymentMethod->method_name ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 text-right">
                                        <p class="font-semibold text-gray-900">Rp {{ number_format($transaction->total_price, 0, ',', '.') }}</p>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-12 flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <p class="text-gray-500 font-medium">Belum ada transaksi</p>
                </div>
            @endif
        </x-card>

        <!-- Low Stock Alert -->
        <x-card>
            <x-slot name="header">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Peringatan Stok</h3>
                        <p class="text-sm text-gray-500">Produk yang perlu restok</p>
                    </div>
                    <a href="{{ route('products') }}?stock_status=low" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium">
                        Lihat Semua
                    </a>
                </div>
            </x-slot>
            
            @if($lowStockProducts->count() > 0)
                <div class="space-y-3">
                    @foreach($lowStockProducts as $product)
                        <div class="flex items-center justify-between p-3 rounded-lg {{ $product->stock <= 0 ? 'bg-red-50 border border-red-200' : 'bg-amber-50 border border-amber-200' }}">
                            <div>
                                <p class="font-medium {{ $product->stock <= 0 ? 'text-red-800' : 'text-amber-800' }}">{{ $product->name }}</p>
                                <p class="text-sm {{ $product->stock <= 0 ? 'text-red-600' : 'text-amber-600' }}">{{ $product->category->name ?? '-' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-bold {{ $product->stock <= 0 ? 'text-red-700' : 'text-amber-700' }}">Stok: {{ $product->stock }}</p>
                                <p class="text-xs {{ $product->stock <= 0 ? 'text-red-500' : 'text-amber-500' }}">Stok-min: {{ $product->min_stock }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="py-12 flex flex-col items-center justify-center text-center">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                    <p class="text-gray-600 font-medium">Semua stok aman!</p>
                    <p class="text-sm text-gray-400 mt-1">Tidak ada produk dengan stok rendah</p>
                </div>
            @endif
        </x-card>
    </div>

    <!-- Load Library Chart.js dari CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // 1. Ambil Data dari Laravel Controller yang Di-encode ke JSON
            const salesData = @json($salesTrend);

            // 2. Ekstrak Label Tanggal dan Total Pendapatan
            const labels = salesData.map(item => item.full_date);
            const totals = salesData.map(item => item.total);

            // 3. Render Chart.js
            const ctx = document.getElementById('salesTrendChart').getContext('2d');
            new Chart(ctx, {
                type: 'line', // Jenis grafik: 'line', 'bar', dll.
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Pendapatan',
                        data: totals,
                        borderColor: '#10b981', // Warna garis (emerald-500)
                        backgroundColor: 'rgba(16, 185, 129, 0.1)', // Warna bayangan bawah garis
                        fill: true,
                        tension: 0.3, // Efek melengkung pada garis
                        borderWidth: 2,
                        pointBackgroundColor: '#10b981',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false // Sembunyikan legend utama jika tidak diperlukan
                        },
                        tooltip: {
                            callbacks: {
                                // Format tooltip angka menjadi Rupiah (Rp)
                                label: function(context) {
                                    let value = context.raw || 0;
                                    return ' Pendapatan: ' + window.WarungGo.formatCurrency(value);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                // Format sumbu Y menjadi format ribuan/jutaan singkat
                                callback: function(value) {
                                    return window.WarungGo.formatCurrency(value);
                                }
                            },
                            grid: {
                                color: 'rgba(229, 231, 235, 0.5)' // Warna garis grid lembut
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        });
    </script>
</x-layouts.app>

