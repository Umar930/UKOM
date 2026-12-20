<x-layouts.app title="Payment Method Management">
    <div x-data="{ modalOpen: false, mode: 'create', form: { id: null, method_name: '', code: '', icon_url: '' } }"
         @keydown.escape.window="modalOpen = false">

        <!-- Page Header -->
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Payment Method Management</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola semua metode pembayaran yang tersedia untuk transaksi warung.</p>
            </div>
            <button type="button"
                @click="mode='create'; form={id:null,method_name:'',code:'',icon_url:''}; modalOpen=true"
                class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Tambah Metode
            </button>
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
        <div class="grid grid-cols-2 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Metode</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-sm text-gray-500 dark:text-gray-400">Sudah Dipakai Transaksi</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['used'] }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 mb-6 shadow-sm">
            <form method="GET" action="{{ route('payment-methods') }}" class="flex flex-col md:flex-row md:items-center gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau kode metode..."
                    class="flex-1 min-w-0 px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">Cari</button>
                    <a href="{{ route('payment-methods') }}" class="px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">Reset</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3">Metode</th>
                            <th class="px-6 py-3">Kode</th>
                            <th class="px-6 py-3">Dipakai</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($paymentMethods as $method)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h4m-8 4h18a1 1 0 001-1V6a1 1 0 00-1-1H3a1 1 0 00-1 1v12a1 1 0 001 1z"></path>
                                        </svg>
                                    </span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{ $method->method_name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $method->code ?: '-' }}</td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $method->transactions_count }} transaksi</td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                        @click="mode='edit'; form={id: {{ $method->id }}, method_name: @js($method->method_name), code: @js($method->code), icon_url: @js($method->icon_url)}; modalOpen=true"
                                        class="px-3 py-1.5 text-sm rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        Edit
                                    </button>
                                    <form action="{{ route('payment-methods.destroy', $method) }}" method="POST"
                                        onsubmit="return confirm('Hapus metode {{ $method->method_name }}?')">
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
                            <td colspan="4" class="px-6 py-10 text-center text-gray-500 dark:text-gray-400">Belum ada metode pembayaran.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($paymentMethods->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $paymentMethods->links() }}
            </div>
            @endif
        </div>

        <!-- Modal -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="modalOpen=false"></div>
            <div class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-xl shadow-xl">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white"
                        x-text="mode === 'create' ? 'Tambah Metode Pembayaran' : 'Edit Metode Pembayaran'"></h3>
                </div>

                <form x-bind:action="mode === 'create' ? '{{ route('payment-methods.store') }}' : '{{ route('payment-methods') }}/' + form.id"
                      method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nama Metode</label>
                        <input type="text" name="method_name" x-model="form.method_name" required maxlength="255"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="Misalnya: Tunai, QRIS, Dana">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Kode (opsional)</label>
                        <input type="text" name="code" x-model="form.code" maxlength="50"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="Misalnya: cash">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">URL Ikon (opsional)</label>
                        <input type="text" name="icon_url" x-model="form.icon_url" maxlength="255"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="https://...">
                    </div>

                    <div class="pt-2 flex justify-end gap-3">
                        <button type="button" @click="modalOpen=false"
                            class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 font-medium">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
