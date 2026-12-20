<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

/**
 * Manajemen seluruh warung/toko (khusus admin pusat).
 */
class StoreController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'semua');

        $query = Store::query()->with('user');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('store_name', 'like', '%' . $search . '%')
                    ->orWhere('address', 'like', '%' . $search . '%')
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($status === 'aktif') {
            $query->where('is_active', true);
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        $stores = $query->orderByDesc('created_at')->paginate(10)->withQueryString();

        $stats = [
            'total' => Store::count(),
            'active' => Store::where('is_active', true)->count(),
            'inactive' => Store::where('is_active', false)->count(),
            'owners' => User::where('role', User::ROLE_OWNER)->count(),
        ];

        return view('pages.admin.stores', compact('stores', 'stats', 'search', 'status'));
    }

    public function update(Request $request, Store $store)
    {
        $validated = $request->validate([
            'store_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'category' => 'nullable|string|max:100',
            'operational_hours' => 'nullable|string|max:150',
            'is_active' => 'nullable|boolean',
        ], [
            'store_name.required' => 'Nama warung wajib diisi.',
            'store_name.max' => 'Nama warung maksimal 255 karakter.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $store->update($validated);

        ActivityLogger::log(
            'store.updated',
            'Memperbarui data warung: ' . $store->store_name,
            subject: $store
        );

        return redirect()->route('stores')->with('success', 'Data warung "' . $store->store_name . '" berhasil diperbarui.');
    }

    public function toggle(Store $store)
    {
        $store->update(['is_active' => ! $store->is_active]);

        $label = $store->is_active ? 'Mengaktifkan' : 'Menonaktifkan';

        ActivityLogger::log(
            $store->is_active ? 'store.activated' : 'store.deactivated',
            $label . ' warung: ' . $store->store_name,
            subject: $store
        );

        return redirect()->route('stores')->with(
            'success',
            'Warung "' . $store->store_name . '" berhasil ' . ($store->is_active ? 'diaktifkan' : 'dinonaktifkan') . '.'
        );
    }

    public function destroy(Store $store)
    {
        // Warung yang sudah punya riwayat transaksi tidak boleh dihapus agar
        // laporan keuangan tidak kehilangan jejak. Nonaktifkan saja.
        if ($store->transactions()->exists()) {
            return redirect()->route('stores')->with(
                'error',
                'Warung "' . $store->store_name . '" sudah memiliki transaksi sehingga tidak bisa dihapus. Gunakan status nonaktif.'
            );
        }

        $name = $store->store_name;
        $store->delete();

        ActivityLogger::log('store.deleted', 'Menghapus warung: ' . $name, subject: $store);

        return redirect()->route('stores')->with('success', 'Warung "' . $name . '" berhasil dihapus.');
    }
}
