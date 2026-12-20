<x-layouts.app title="Semua Notifikasi">
    <!-- Page Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 border-l-4 border-theme-500 pl-3">History Notifikasi</h1>
            <p class="mt-1 text-sm text-gray-500">Lihat semua daftar notifikasi yang tersimpan di sistem.</p>
        </div>
        <div>
            <form action="{{ route('notifications.markAllRead') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 font-medium cursor-pointer">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Tandai Semua Dibaca
                </button>
            </form>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    @php
        $hasFilter = request()->anyFilled(['type', 'action', 'status', 'date_from', 'date_to']);
    @endphp

    <!-- Filters -->
    <div class="bg-white p-4 sm:p-5 rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 class="text-sm font-semibold text-gray-900">Filter Notifikasi</h2>
            @if($hasFilter)
            <a href="{{ route('notifications.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Reset Filter
            </a>
            @endif
        </div>

        <form action="{{ route('notifications.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Tipe</label>
                <select name="type" class="w-full min-w-0 truncate rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
                    <option value="">Semua Tipe</option>
                    <option value="product_alert" {{ request('type') == 'product_alert' ? 'selected' : '' }}>Peringatan Stok & Habis</option>
                    <option value="transaction" {{ request('type') == 'transaction' ? 'selected' : '' }}>Status Pembayaran</option>
                    <option value="user_alert" {{ request('type') == 'user_alert' ? 'selected' : '' }}>Perubahan Data User</option>
                    <option value="new_order" {{ request('type') == 'new_order' ? 'selected' : '' }}>Pesanan Baru</option>
                </select>
            </div>

            @if(request('type') == 'product_alert')
            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="w-full min-w-0 rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="menipis" {{ request('status') == 'menipis' ? 'selected' : '' }}>Menipis</option>
                    <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>Habis</option>
                </select>
            </div>
            @elseif(request('type') == 'transaction')
            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Status Pembayaran</label>
                <select name="status" class="w-full min-w-0 rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="berhasil" {{ request('status') == 'berhasil' ? 'selected' : '' }}>Berhasil</option>
                    <option value="gagal" {{ request('status') == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    <option value="dibatalkan" {{ request('status') == 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>
            @elseif(request('type') == 'new_order')
            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Status Pesanan</label>
                <select name="status" class="w-full min-w-0 rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="lunas" {{ request('status') == 'lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="belum lunas" {{ request('status') == 'belum lunas' ? 'selected' : '' }}>Belum Lunas</option>
                </select>
            </div>
            @elseif(request('type') == 'user_alert')
            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Aksi</label>
                <select name="action" class="w-full min-w-0 rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
                    <option value="">Semua Aksi</option>
                    <option value="added" {{ request('action') == 'added' ? 'selected' : '' }}>Ditambahkan</option>
                    <option value="deleted" {{ request('action') == 'deleted' ? 'selected' : '' }}>Dihapus</option>
                </select>
            </div>
            @endif

            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Dari Tanggal & Jam</label>
                <input type="datetime-local" name="date_from" value="{{ request('date_from') }}" class="block w-full min-w-0 rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
            </div>
            <div class="min-w-0">
                <label class="block text-sm font-medium text-gray-700 mb-1">Sampai Tanggal & Jam</label>
                <input type="datetime-local" name="date_to" value="{{ request('date_to') }}" class="block w-full min-w-0 rounded-lg border-gray-300 focus:border-theme-500 focus:ring-theme-500" onchange="this.form.submit()">
            </div>
        </form>
    </div>

    <!-- Notification List -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        @if($notifications->count() > 0)
        <ul class="divide-y divide-gray-200">
            @foreach($notifications as $notification)
            @php
                $data = is_array($notification->data) ? $notification->data : [];
                $status = strtolower($data['status'] ?? '');
                $action = strtolower($data['action'] ?? '');

                $iconColor = match ($notification->type) {
                    'product_alert' => $status === 'habis' ? 'bg-red-100 text-red-600' : 'bg-amber-100 text-amber-600',
                    'new_order' => $status === 'lunas' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600',
                    'transaction' => $status === 'berhasil' ? 'bg-emerald-100 text-emerald-600' : ($status === 'dibatalkan' ? 'bg-gray-100 text-gray-600' : 'bg-red-100 text-red-600'),
                    'user_alert' => $action === 'added' ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600',
                    default => 'bg-theme-100 text-theme-600',
                };

                $badgeColor = match ($notification->type) {
                    'product_alert' => $status === 'habis' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800',
                    'new_order' => $status === 'lunas' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800',
                    'transaction' => $status === 'berhasil' ? 'bg-emerald-100 text-emerald-800' : ($status === 'dibatalkan' ? 'bg-gray-100 text-gray-800' : 'bg-red-100 text-red-800'),
                    'user_alert' => $action === 'added' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800',
                    default => 'bg-theme-100 text-theme-700',
                };
            @endphp
            <li class="p-4 sm:p-6 hover:bg-gray-50 transition-colors {{ !$notification->is_read ? 'bg-blue-50/30' : '' }}">
                <div class="flex items-start gap-3 sm:gap-4">
                    <div class="flex-shrink-0">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full {{ $iconColor }}">
                            @if($notification->type === 'product_alert')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            @elseif($notification->type === 'new_order')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                </svg>
                            @elseif($notification->type === 'transaction')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            @elseif($notification->type === 'user_alert')
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                </svg>
                            @else
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            @endif
                        </span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1 sm:gap-4 mb-1">
                            <h3 class="text-sm font-bold text-gray-900 {{ !$notification->is_read ? 'text-theme-600' : '' }}">
                                {{ $notification->title }}

                                @if($notification->type === 'product_alert')
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badgeColor }}">
                                        {{ $data['status'] ?? 'Menipis' }}
                                    </span>
                                @elseif($notification->type === 'new_order')
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badgeColor }}">
                                        {{ ucfirst($status ?: '-') }}
                                    </span>
                                @elseif($notification->type === 'transaction')
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badgeColor }}">
                                        {{ ucfirst($status ?: '-') }}
                                    </span>
                                @elseif($notification->type === 'user_alert')
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badgeColor }}">
                                        {{ $action === 'added' ? 'Baru' : 'Dihapus' }}
                                    </span>
                                @endif

                                @if(!$notification->is_read)
                                <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                    Baru
                                </span>
                                @endif
                            </h3>
                            <span class="text-xs text-gray-500 whitespace-nowrap" data-regional-date="{{ $notification->created_at->toIso8601String() }}" data-regional-date-format="datetime">{{ $notification->created_at->format('d M Y, H:i') }}</span>
                        </div>

                        <p class="text-sm text-gray-600 mb-2">{{ $notification->message }}</p>

                        @if($data)
                        <div class="mt-2 bg-gray-50 rounded-lg p-3 text-xs text-gray-700 grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @if($notification->type === 'transaction' || $notification->type === 'new_order')
                                <div><span class="font-semibold text-gray-500">User:</span> {{ $data['user_name'] ?? '-' }} ({{ $data['user_email'] ?? '-' }})</div>
                                <div><span class="font-semibold text-gray-500">Invoice:</span> {{ $data['invoice_code'] ?? '-' }}</div>
                                @if($notification->type === 'transaction')
                                    <div><span class="font-semibold text-gray-500">Metode:</span> {{ $data['payment_method'] ?? '-' }}</div>
                                @else
                                    <div><span class="font-semibold text-gray-500">Status:</span> {{ ucfirst($data['status'] ?? '-') }}</div>
                                @endif
                                <div><span class="font-semibold text-gray-500">Total:</span> Rp {{ number_format($data['total_price'] ?? 0, 0, ',', '.') }}</div>
                            @elseif($notification->type === 'user_alert')
                                <div><span class="font-semibold text-gray-500">Nama Lengkap:</span> {{ $data['user_name'] ?? '-' }}</div>
                                <div><span class="font-semibold text-gray-500">Email:</span> {{ $data['user_email'] ?? '-' }}</div>
                                <div><span class="font-semibold text-gray-500">ID User:</span> #{{ $data['user_id'] ?? '-' }}</div>
                            @elseif($notification->type === 'product_alert')
                                <div><span class="font-semibold text-gray-500">Nama Produk:</span> {{ $data['product_name'] ?? '-' }}</div>
                                <div><span class="font-semibold text-gray-500">ID Produk:</span> #{{ $data['product_id'] ?? '-' }}</div>
                                <div><span class="font-semibold text-gray-500">Sisa Stok:</span> <span class="{{ ($data['stock'] ?? 0) <= 0 ? 'text-red-600 font-bold' : 'text-amber-600 font-bold' }}">{{ $data['stock'] ?? 0 }}</span></div>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
            </li>
            @endforeach
        </ul>
        <div class="p-4 border-t border-gray-200">
            {{ $notifications->links() }}
        </div>
        @else
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-1">Belum ada notifikasi</h3>
            <p class="text-gray-500">Tidak ada riwayat notifikasi yang sesuai dengan filter Anda.</p>
        </div>
        @endif
    </div>
</x-layouts.app>
