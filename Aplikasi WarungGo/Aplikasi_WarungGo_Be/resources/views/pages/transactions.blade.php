<x-layouts.app title="Transaksi">
    <!-- Page Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Riwayat Transaksi</h1>
            <p class="mt-1 text-sm text-gray-500">Lihat semua transaksi penjualan.</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-lg p-4 border border-gray-200 shadow-sm">
            <p class="text-sm text-gray-500">Transaksi Hari Ini</p>
            <p class="text-2xl font-bold text-gray-900">{{ $stats['today_count'] }}</p>
        </div>
        <div class="bg-emerald-50 rounded-lg p-4 border border-emerald-200">
            <p class="text-sm text-emerald-600">Pendapatan Hari Ini</p>
            <p class="text-2xl font-bold text-emerald-700">Rp {{ number_format($stats['today_total'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
            <p class="text-sm text-blue-600">Pendapatan Bulan Ini</p>
            <p class="text-2xl font-bold text-blue-700">Rp {{ number_format($stats['month_total'], 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg border border-gray-200 p-4 mb-6 shadow-sm">
        <form method="GET" action="{{ route('transactions') }}" class="flex flex-col lg:flex-row lg:items-center gap-4">
            <div class="flex-1">
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari berdasarkan nomor invoice..."
                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <span class="text-gray-500">-</span>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <select name="payment_method" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="">Semua Pembayaran</option>
                    @foreach($paymentMethods as $method)
                    <option value="{{ $method->id }}" {{ request('payment_method') == $method->id ? 'selected' : '' }}>
                        {{ $method->method_name }}
                    </option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'start_date', 'end_date', 'payment_method']))
                <a href="{{ route('transactions') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Transactions Table -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        @if($transactions->count() > 0)
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kasir</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pembayaran</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Detail</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($transactions as $transaction)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <p class="font-mono font-medium text-gray-900">{{ $transaction->invoice_code }}</p>
                        </td>
                        <td class="px-6 py-4 text-gray-600">
                            <span data-regional-date="{{ $transaction->transaction_date->toIso8601String() }}" data-regional-date-format="date">{{ $transaction->transaction_date->format('d M Y') }}</span>
                            <span class="text-gray-400" data-regional-date="{{ $transaction->transaction_date->toIso8601String() }}" data-regional-date-format="time">{{ $transaction->transaction_date->format('H:i') }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600">{{ $transaction->user->name ?? '-' }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                                {{ $transaction->paymentMethod->method_name ?? $transaction->payment_method ?? '-' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-gray-900">
                            Rp {{ number_format($transaction->total_price, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <button
                                type="button"
                                onclick="showDetail({{ $transaction->id }})"
                                class="text-emerald-600 hover:text-emerald-700 font-medium text-sm">
                                Lihat Detail
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $transactions->links() }}
        </div>
        @else
        <div class="px-6 py-16 text-center">
            <div class="flex flex-col items-center justify-center">
                <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                </div>
                <p class="text-gray-600 font-medium text-lg">Belum ada transaksi</p>
                <p class="text-sm text-gray-400 mt-1 max-w-sm">Transaksi akan muncul di sini setelah ada penjualan</p>
            </div>
        </div>
        @endif
    </div>

    <!-- Detail Modal -->
    <div id="detailModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
            <div class="fixed inset-0 bg-black/50 transition-opacity" onclick="closeModal()"></div>
            <div class="relative bg-white dark:bg-gray-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all w-full max-w-md my-8 flex flex-col max-h-[90vh] border-2 border-emerald-400/70 ring-4 ring-emerald-500/10">
                
                <!-- Receipt Header (Mobile Primary Container Style) -->
                <div class="bg-emerald-800 text-white p-4 relative flex flex-col items-center justify-center min-h-[72px]">
                    <h2 id="modalStoreName" class="text-xl font-bold tracking-wide text-center">WarungGo</h2>
                    <p class="text-xs text-emerald-100/80">Struk Pembayaran</p>
                    <button type="button" onclick="closeModal()" class="absolute right-4 top-1/2 -translate-y-1/2 text-white/80 hover:text-white p-1 rounded-full hover:bg-emerald-700/50 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>

                <!-- Receipt Content (Scrollable) -->
                <div id="detailContent" class="overflow-y-auto p-6 space-y-6 flex-1">
                    <!-- Loading state default -->
                    <div class="text-center py-12">
                        <svg class="animate-spin h-8 w-8 text-emerald-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">Memuat rincian transaksi...</p>
                    </div>
                </div>

                <!-- Action Buttons Footer -->
                <div id="modalFooter" class="bg-gray-50 border-t border-gray-100 p-4 space-y-2 hidden">
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" onclick="shareReceipt()" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 text-white rounded-xl font-medium hover:text-gray-700 text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                            </svg>
                            Bagikan
                        </button>
                        <button type="button" onclick="window.print()" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-600 text-white rounded-xl font-medium hover:text-gray-700 transition text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                            </svg>
                            Cetak Struk
                        </button>
                    </div>
                    <button type="button" onclick="closeModal()" class="w-full px-4 py-2 bg-emerald-600 text-white hover:text-gray-700 font-medium text-sm rounded-xl">
                        Tutup
                    </button>
                </div>

            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const STORE_NAME = @json($storeName ?? 'WarungGo');
        let currentTransactionData = null;

        function closeModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }

        async function showDetail(id) {
            const modal = document.getElementById('detailModal');
            const detailContent = document.getElementById('detailContent');
            const modalFooter = document.getElementById('modalFooter');
            
            document.getElementById('modalStoreName').innerText = STORE_NAME;
            modalFooter.classList.add('hidden');
            modal.classList.remove('hidden');

            detailContent.innerHTML = `
                <div class="text-center py-12">
                    <svg class="animate-spin h-8 w-8 text-emerald-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <p class="mt-2 text-sm text-gray-500">Memuat rincian transaksi...</p>
                </div>
            `;

            try {
                const response = await fetch(`/transactions/${id}`);
                const data = await response.json();
                currentTransactionData = data;

                const paymentMethodName =
                    (typeof data.payment_method === 'object' && data.payment_method && data.payment_method.method_name) ||
                    (typeof data.payment_method === 'string' ? data.payment_method : '') ||
                    '-';

                // Format Rincian Produk (ReceiptItemRow)
                let itemsHtml = '';
                data.details.forEach(item => {
                    const name = item.product?.name || item.product_name || '-';
                    const unitSymbol = item.product?.unit?.symbol || 'pcs';
                    const numericQty = parseFloat(item.qty);
                    const formattedQty = Number.isNaN(numericQty) ? item.qty : numericQty.toString();
                    const  price = parseInt(item.price).toLocaleString('id-ID');
                    const subtotal = parseInt(item.subtotal).toLocaleString('id-ID');

                    itemsHtml += `
                        <div class="flex justify-between items-start py-2 border-b border-gray-100 last:border-0">
                            <div class="pr-2">
                                <p class="text-sm font-medium text-gray-900">${name}</p>
                                <p class="text-xs text-gray-400 mt-0.5">${formattedQty} ${unitSymbol} x Rp ${price}/${unitSymbol}</p>
                            </div>
                            <p class="text-sm font-semibold text-gray-900 whitespace-nowrap">Rp ${subtotal}</p>
                        </div>
                    `;
                });

                const total = parseInt(data.total_price).toLocaleString('id-ID');
                const paid = parseInt(data.paid_amount).toLocaleString('id-ID');
                const change = parseInt(data.change_amount).toLocaleString('id-ID');
                const trxDate = new Date(data.transaction_date);
                
                const formattedDate = trxDate.toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });

                detailContent.innerHTML = `
                    <!-- 1. Success Icon -->
                    <div class="flex justify-center">
                        <div class="w-20 h-20 bg-emerald-100/70 rounded-full flex items-center justify-center">
                            <span class="text-emerald-600 text-4xl font-bold">✓</span>
                        </div>
                    </div>

                    <!-- 2. Transaction Info Header -->
                    <div class="text-center space-y-1">
                        <h3 class="text-xl font-bold text-emerald-600">Transaksi Berhasil</h3>
                        <p class="text-base font-medium text-gray-800 font-mono">${data.invoice_code}</p>
                        <p class="text-xs text-gray-400">${formattedDate}</p>
                    </div>

                    <hr class="border-gray-200">

                    <!-- 3. Detail Pembelian Header & Item List -->
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 mb-3">Detail Pembelian</h4>
                        <div class="space-y-1">
                            ${itemsHtml}
                        </div>
                    </div>

                    <hr class="border-gray-200">

                    <!-- 4. Payment Summary Section -->
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between text-gray-500">
                            <span>Subtotal</span>
                            <span class="font-medium text-gray-800">Rp ${total}</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>Metode Pembayaran</span>
                            <span class="font-medium text-gray-800">${paymentMethodName}</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>Nominal Bayar</span>
                            <span class="font-medium text-gray-800">Rp ${paid}</span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span>Kembalian</span>
                            <span class="font-medium text-gray-800">Rp ${change}</span>
                        </div>
                        <div class="flex justify-between font-bold text-base text-gray-900 pt-2 border-t border-gray-100">
                            <span>Total</span>
                            <span class="text-emerald-600">Rp ${total}</span>
                        </div>
                    </div>
                `;

                modalFooter.classList.remove('hidden');

            } catch (error) {
                detailContent.innerHTML = `
                    <div class="text-center py-12 text-red-500">
                        <p class="font-medium">Gagal memuat detail transaksi</p>
                        <p class="text-xs text-gray-400 mt-1">Silakan coba beberapa saat lagi</p>
                    </div>
                `;
            }
        }

        // Fungsi opsional untuk Share Struk via Web Share API
        function shareReceipt() {
            if (!currentTransactionData) return;
            
            const shareText = `Struk Pembayaran ${STORE_NAME}\nInvoice: ${currentTransactionData.invoice_code}\nTotal: Rp ${parseInt(currentTransactionData.total_price).toLocaleString('id-ID')}`;

            if (navigator.share) {
                navigator.share({
                    title: `Struk - ${currentTransactionData.invoice_code}`,
                    text: shareText,
                }).catch(() => {});
            } else {
                navigator.clipboard.writeText(shareText);
                alert('Detail struk telah disalin ke clipboard!');
            }
        }
    </script>
    @endpush
</x-layouts.app>