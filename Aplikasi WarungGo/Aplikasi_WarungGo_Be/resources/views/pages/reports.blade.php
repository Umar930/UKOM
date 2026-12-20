<x-layouts.app title="Laporan Keuangan">
    <!-- Page Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan Keuangan</h1>
            <p class="mt-1 text-sm text-gray-500">Analisis pendapatan, pengeluaran, dan profit bisnis Anda.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('reports.export.pdf', request()->query()) }}" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Export PDF
            </a>
            <a href="{{ route('reports.export.excel', request()->query()) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Export Excel
            </a>
        </div>
    </div>

    <!-- Date Range Picker -->
    <div class="bg-white rounded-lg border border-gray-200 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('reports') }}" class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="flex items-center gap-2">
                <span class="text-sm text-gray-600">Periode:</span>
                <input type="date" name="start_date" value="{{ $start->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <span class="text-gray-400">-</span>
                <input type="date" name="end_date" value="{{ $end->format('Y-m-d') }}" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('reports', ['period' => 'today']) }}" class="px-3 py-1.5 text-sm {{ $period == 'today' ? 'bg-emerald-100 text-emerald-700 font-medium' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg transition-colors">Hari Ini</a>
                <a href="{{ route('reports', ['period' => 'week']) }}" class="px-3 py-1.5 text-sm {{ $period == 'week' ? 'bg-emerald-100 text-emerald-700 font-medium' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg transition-colors">Minggu Ini</a>
                <a href="{{ route('reports', ['period' => 'month']) }}" class="px-3 py-1.5 text-sm {{ $period == 'month' ? 'bg-emerald-100 text-emerald-700 font-medium' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg transition-colors">Bulan Ini</a>
                <a href="{{ route('reports', ['period' => 'year']) }}" class="px-3 py-1.5 text-sm {{ $period == 'year' ? 'bg-emerald-100 text-emerald-700 font-medium' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg transition-colors">Tahun Ini</a>
            </div>
            <button type="submit" class="sm:ml-auto inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Terapkan
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <!-- Total Transactions -->
        <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <p class="text-sm text-gray-500 font-medium">Total Transaksi</p>
                <div class="p-2 bg-gray-100 rounded-lg">
                    <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($totalTransactions) }}</p>
            <p class="text-xs text-gray-400 mt-1">transaksi</p>
        </div>

        <!-- Revenue -->
        <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-lg p-5 shadow-sm">
            <div class="text-white">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-emerald-100 font-medium text-sm">Total Pendapatan</p>
                    <div class="p-2 bg-white/20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-2xl font-bold font-mono">Rp {{ number_format($totalSales, 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- Expense -->
        <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg p-5 shadow-sm">
            <div class="text-white">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-red-100 font-medium text-sm">Total Pengeluaran</p>
                    <div class="p-2 bg-white/20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-2xl font-bold font-mono">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</p>
            </div>
        </div>

        <!-- Net Profit -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg p-5 shadow-sm">
            <div class="text-white">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-blue-100 font-medium text-sm">Profit Bersih</p>
                    <div class="p-2 bg-white/20 rounded-lg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
                <p class="text-2xl font-bold font-mono">Rp {{ number_format($netProfit, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <!-- Additional Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
            <p class="text-sm text-gray-500 mb-2">Gross Profit (Pendapatan - HPP)</p>
            <p class="text-xl font-bold text-gray-900">Rp {{ number_format($grossProfit, 0, ',', '.') }}</p>
        </div>
        <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
            <p class="text-sm text-gray-500 mb-2">Harga Pokok Penjualan (HPP)</p>
            <p class="text-xl font-bold text-gray-900">Rp {{ number_format($costOfGoods, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Sales Trend Chart -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="p-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Grafik Penjualan</h3>
                <p class="text-sm text-gray-500">Pendapatan harian</p>
            </div>
            <div class="p-4">
                <div id="salesChartContainer" class="relative h-64">
                    <canvas id="salesChart"></canvas>
                </div>
                <div id="noSalesData" class="h-48 hidden items-center justify-center bg-gray-50 rounded-lg">
                    <div class="text-center">
                        <svg class="w-12 h-12 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">Belum ada data penjualan</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
            <div class="p-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Berdasarkan Metode Pembayaran</h3>
                <p class="text-sm text-gray-500">Distribusi penjualan</p>
            </div>
            <div class="p-4">
                @if($salesByPayment->count() > 0)
                <div class="relative h-64">
                    <canvas id="paymentChart"></canvas>
                </div>
                @else
                <div class="h-48 flex items-center justify-center bg-gray-50 rounded-lg">
                    <div class="text-center">
                        <svg class="w-12 h-12 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">Belum ada data pembayaran</p>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <!-- Best Products -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Produk Terlaris</h3>
                <p class="text-sm text-gray-500">Top 10 produk dengan penjualan tertinggi</p>
            </div>
            @if($bestProducts->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Produk</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Terjual</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Revenue</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($bestProducts as $index => $product)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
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
                                        <p class="text-sm font-medium text-gray-900 truncate">{{ $product->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $product->category ?: '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">{{ \App\Support\Format::qty($product->total_sold) }} {{ $product->unit_symbol ?: 'pcs' }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium text-emerald-600">Rp {{ number_format($product->total_revenue, 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="px-6 py-12 text-center">
                <p class="text-gray-500">Belum ada data produk terjual</p>
            </div>
            @endif
        </div>

        <!-- Expense Breakdown -->
        <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">Breakdown Pengeluaran</h3>
                <p class="text-sm text-gray-500">Pengeluaran berdasarkan judul pengeluaran</p>
            </div>
            @if($expenseBreakdown->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Barang</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catatan</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Harga</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($expenseBreakdown as $expense)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $expense->title }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $expense->amounts ?: '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500 max-w-[220px]">{{ $expense->notes ?: '-' }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium text-red-600">Rp {{ number_format($expense->total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-sm text-gray-500">
                                {{ $totalExpenses > 0 ? number_format(($expense->total / $totalExpenses) * 100, 1) : 0 }}%
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="px-6 py-12 text-center">
                <p class="text-gray-500">Belum ada data pengeluaran</p>
            </div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
        const ctxSales = document.getElementById('salesChart')?.getContext('2d');
        if (!ctxSales) return;

        let salesChart = new Chart(ctxSales, {
            type: 'line',
            data: {
                labels: @json($chartLabels),
                datasets: [{
                    label: 'Pendapatan',
                    data: @json($chartTotals),
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return window.WarungGo.formatCurrency(value);
                            }
                        }
                    }
                }
            }
        });

        function fetchLatestChartData() {
            const queryParams = window.location.search;
            
            fetch(`{{ route('reports.chart-data') }}${queryParams}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                salesChart.data.labels = data.labels;
                salesChart.data.datasets[0].data = data.totals;
                
                salesChart.update();
            })
            .catch(error => console.error('Gagal memperbarui grafik:', error));
        }

        setInterval(fetchLatestChartData, 10000);

        const ctxPayment = document.getElementById('paymentChart')?.getContext('2d');
        if (ctxPayment) {
            new Chart(ctxPayment, {
                type: 'doughnut', // Bisa diganti 'pie' jika lebih suka pie chart
                data: {
                    labels: @json($paymentLabels),
                    datasets: [{
                        data: @json($paymentTotals),
                        backgroundColor: [
                            '#10B981', // Emerald / Hijau
                            '#3B82F6', // Blue / Biru
                            '#F59E0B', // Amber / Kuning
                            '#EF4444', // Red / Merah
                            '#8B5CF6', // Purple / Ungu
                            '#6B7280'  // Gray / Abu-abu
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed !== null) {
                                        label += window.WarungGo.formatCurrency(context.parsed);
                                    }
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        }
    });
    </script>
    @endpush
</x-layouts.app>