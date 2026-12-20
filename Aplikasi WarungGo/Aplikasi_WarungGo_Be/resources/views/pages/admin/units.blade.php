<x-layouts.app title="Unit Management">
    <div x-data="{ modalOpen: false, mode: 'create', form: { id: null, name: '', symbol: '', is_decimal: false } }"
         @keydown.escape.window="modalOpen = false">

        <!-- Page Header -->
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Unit Management</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola semua satuan produk (pcs, kg, liter, dus, dan lainnya).</p>
            </div>
            <button type="button"
                @click="mode='create'; form={id:null,name:'',symbol:'',is_decimal:false}; modalOpen=true"
                class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Tambah Satuan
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
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Satuan</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-sm text-gray-500 dark:text-gray-400">Satuan Desimal</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['decimal'] }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 shadow-sm">
                <p class="text-sm text-gray-500 dark:text-gray-400">Satuan Bulat</p>
                <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['integer'] }}</p>
            </div>
        </div>

        <!-- Filter -->
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 mb-6 shadow-sm">
            <form method="GET" action="{{ route('units') }}" class="flex flex-col md:flex-row md:items-center gap-3">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau simbol satuan..."
                    class="flex-1 min-w-0 px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">Cari</button>
                    <a href="{{ route('units') }}" class="px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">Reset</a>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/40 text-left text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3">Nama Satuan</th>
                            <th class="px-6 py-3">Simbol</th>
                            <th class="px-6 py-3">Tipe</th>
                            <th class="px-6 py-3">Dipakai</th>
                            <th class="px-6 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($units as $unit)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-6 py-3 font-medium text-gray-900 dark:text-white">{{ $unit->name }}</td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $unit->symbol }}</td>
                            <td class="px-6 py-3">
                                @if($unit->is_decimal)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-cyan-100 text-cyan-700 dark:bg-cyan-900/40 dark:text-cyan-300">Desimal</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">Bulat</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $unit->products_count }} produk</td>
                            <td class="px-6 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                        @click="mode='edit'; form={id: {{ $unit->id }}, name: @js($unit->name), symbol: @js($unit->symbol), is_decimal: {{ $unit->is_decimal ? 'true' : 'false' }}}; modalOpen=true"
                                        class="px-3 py-1.5 text-sm rounded-lg border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        Edit
                                    </button>
                                    <form action="{{ route('units.destroy', $unit) }}" method="POST"
                                        onsubmit="return confirm('Hapus satuan {{ $unit->name }}?')">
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
                            <td colspan="5" class="px-6 py-10 text-center text-gray-500 dark:text-gray-400">Belum ada satuan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($units->hasPages())
            <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                {{ $units->links() }}
            </div>
            @endif
        </div>

        <!-- Modal -->
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="modalOpen=false"></div>
            <div class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-xl shadow-xl">
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white"
                        x-text="mode === 'create' ? 'Tambah Satuan' : 'Edit Satuan'"></h3>
                </div>

                <form x-bind:action="mode === 'create' ? '{{ route('units.store') }}' : '{{ route('units') }}/' + form.id"
                      method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Nama Satuan</label>
                        <input type="text" name="name" x-model="form.name" required maxlength="100"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="Misalnya: Kilogram">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Simbol</label>
                        <input type="text" name="symbol" x-model="form.symbol" required maxlength="20"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                            placeholder="Misalnya: kg">
                    </div>

                    <label class="flex items-start gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-700/40 cursor-pointer">
                        <input type="hidden" name="is_decimal" value="0">
                        <input type="checkbox" name="is_decimal" value="1" x-model="form.is_decimal"
                            class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-medium text-gray-900 dark:text-white">Satuan desimal</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Aktifkan untuk satuan yang boleh pecahan seperti kg atau liter.</span>
                        </span>
                    </label>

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
