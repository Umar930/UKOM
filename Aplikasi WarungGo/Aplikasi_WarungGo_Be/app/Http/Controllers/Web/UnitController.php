<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Units;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

/**
 * Manajemen satuan produk (khusus admin pusat).
 */
class UnitController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $units = Units::query()
            ->withCount('products')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('symbol', 'like', '%' . $search . '%');
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Units::count(),
            'decimal' => Units::where('is_decimal', true)->count(),
            'integer' => Units::where('is_decimal', false)->count(),
        ];

        return view('pages.admin.units', compact('units', 'stats', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:units,name',
            'symbol' => 'required|string|max:20',
            'is_decimal' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.unique' => 'Nama satuan sudah digunakan.',
            'symbol.required' => 'Simbol satuan wajib diisi.',
        ]);

        $validated['is_decimal'] = $request->boolean('is_decimal');

        $unit = Units::create($validated);

        ActivityLogger::log(
            'unit.created',
            'Menambahkan satuan: ' . $unit->name . ' (' . $unit->symbol . ')',
            subject: $unit
        );

        return redirect()->route('units')->with('success', 'Satuan "' . $unit->name . '" berhasil ditambahkan.');
    }

    public function update(Request $request, Units $unit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:units,name,' . $unit->id,
            'symbol' => 'required|string|max:20',
            'is_decimal' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.unique' => 'Nama satuan sudah digunakan.',
            'symbol.required' => 'Simbol satuan wajib diisi.',
        ]);

        $validated['is_decimal'] = $request->boolean('is_decimal');

        $unit->update($validated);

        ActivityLogger::log(
            'unit.updated',
            'Memperbarui satuan: ' . $unit->name . ' (' . $unit->symbol . ')',
            subject: $unit
        );

        return redirect()->route('units')->with('success', 'Satuan "' . $unit->name . '" berhasil diperbarui.');
    }

    public function destroy(Units $unit)
    {
        if ($unit->products()->exists()) {
            return redirect()->route('units')->with(
                'error',
                'Satuan "' . $unit->name . '" masih dipakai produk sehingga tidak bisa dihapus.'
            );
        }

        $name = $unit->name;
        $unit->delete();

        ActivityLogger::log('unit.deleted', 'Menghapus satuan: ' . $name, subject: $unit);

        return redirect()->route('units')->with('success', 'Satuan "' . $name . '" berhasil dihapus.');
    }
}
