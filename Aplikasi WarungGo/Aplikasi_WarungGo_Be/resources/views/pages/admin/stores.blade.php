<x-layouts.app title="Store Management">
    <div x-data="{ modalOpen: false, form: { id: null, store_name: '', address: '', phone: '', category: '', operational_hours: '', is_active: true } }"
         @keydown.escape.window="modalOpen = false">

        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Store Management</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola seluruh warung/toko yang terdaftar di platform.</p>
        </div>

        @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg">{{ session('error') }}</div>
        @endif
        @if($errors->any())
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Warung</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-emerald-50 dark:bg-emerald-900/20 rounded-lg p-4 border border-emerald-200 dark:border-emerald-800">
                <p class="text-sm text-emerald-600 dark:text-emerald-400">Aktif</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300">{{ $stats['active'] }}</p>
            </div>
            <div class="bg-gray-100 dark:bg-gray-700/40 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <p class="text-sm text-gray-600 dark:text-gray-300">Nonaktif</p>
                <p class="text-2xl font-bold text-gray-700 dark:text-gray-200">{{ $stats['inactive'] }}</p>
            </div>
            <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-4 border border-purple-200 dark:border-purple-800">
                <p class="text-sm text-purple-600 dark:text-purple-400">Total Owner</p>
                <p class="text-2xl font-bold text-purple-700 dark:text-purple-300">{{ $stats['owners'] }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 mb-6 shadow-sm">
            <form method="GET" action="{{ route('stores') }}" class="flex flex-col md:flex-row md:items-center gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama warung, alamat, atau owner..."
                    class="flex-1 min-w-0 px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <select name="status"
                    class="px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    <option value="semua" @selected($status === 'semua')>Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">Filter</button>
                    <a href="{{ route('stores') }}" class="px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">Reset</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3">Warung</th>
                            <th class="px-6 py-3">Owner</th>
                            <th class="px-6 py-3">Data</th>
                            <th class="px-6 py-3">Terdaftar</th>
                            <th class="px-6 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($stores as $store)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-6 py-3">
                                <p class="font-medium text-gray-900 dark:text-white">{{ $store->store_name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $store->address ?: 'Alamat belum diisi' }}</p>
                            </td>
                            <td class="px-6 py-3">
                                <p class="text-gray-800 dark:text-gray-200">{{ $store->user->name ?? '-' }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $store->user->email ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                {{ $store->products_count }} produk &middot; {{ $store->transactions_count }} transaksi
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
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-2 whitespace-nowrap">
                                    <button type="button"
                                        @click="form = {
                                            id: {{ $store->id }},
                                            store_name: @js($store->store_name),
                                            address: @js($store->address),
                                            phone: @js($store->phone),
                                            category: @js($store->category),
                                            operational_hours: @js($store->operational_hours),
                                            is_active: {{ $store->is_active ? 'true' : 'false' }}
                                        }; modalOpen = true"
                                        class="px-3 py-1.5 text-sm rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        Edit
                                    </button>

                                    <form action="{{ route('stores.toggle', $store) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="px-3 py-1.5 text-sm rounded-lg border border-amber-200 dark:border-amber-800 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-900/20">
                                            {{ $store->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('stores.destroy', $store) }}" method="POST"
                                        onsubmit="return confirm('Hapus warung {{ $store->store_name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 text-sm rounded-lg border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500 dark:text-gray-400">Belum ada warung.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($stores->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $stores->links() }}
            </div>
            @endif
        </div>

        <!-- Modal Edit -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="modalOpen=false"></div>
            <div class="relative w-full max-w-lg bg-white dark:bg-gray-800 rounded-xl shadow-xl max-h-[90vh] overflow-y-auto">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Warung</h3>
                </div>

                <form x-bind:action="'{{ route('stores') }}/' + form.id" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nama Warung</label>
                        <input type="text" name="store_name" x-model="form.store_name" required maxlength="255"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Alamat</label>
                        <textarea name="address" x-model="form.address" rows="2" maxlength="500"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Telepon</label>
                            <input type="text" name="phone" x-model="form.phone" maxlength="20"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Jenis Warung</label>
                            <input type="text" name="category" x-model="form.category" maxlength="100"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Jam Operasional</label>
                        <input type="text" name="operational_hours" x-model="form.operational_hours" maxlength="150"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="Misalnya: 07.00 - 21.00">
                    </div>

                    <div class="flex items-center justify-between p-3 rounded-lg bg-gray-50 dark:bg-gray-700/40">
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-white">Status Warung</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Warung nonaktif tetap menyimpan seluruh datanya.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                                class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                            <span class="text-sm text-gray-700 dark:text-gray-300" x-text="form.is_active ? 'Aktif' : 'Nonaktif'"></span>
                        </label>
                    </div>

                    <div class="pt-2 flex justify-end gap-3">
                        <button type="button" @click="modalOpen=false"
                            class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 font-medium">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
