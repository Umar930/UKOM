<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ExpenseController extends Controller
{
    /**
     * Get expenses list
     */
    public function index(Request $request)
    {
        $query = Expense::query();

        // Search
        if ($request->filled('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->whereDate('expense_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('expense_date', '<=', $request->end_date);
        }

        $expenses = $query->orderByDesc('expense_date')->paginate(15)->withQueryString();

        // Stats
        $today = Carbon::today();
        $stats = [
            'today' => Expense::whereDate('expense_date', $today)->sum('total_price'),
            'month' => Expense::whereMonth('expense_date', Carbon::now()->month)
                              ->whereYear('expense_date', Carbon::now()->year)
                              ->sum('total_price'),
        ];

        return view('pages.expenses', compact('expenses', 'stats'));
    }

    /**
     * Store new expense
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'nullable|string|max:100',
            'total_price' => 'required|numeric|min:0',
            'note' => 'nullable|string',
            'expense_date' => 'required|date',
        ], [
            'total_price.required' => 'Total harga wajib diisi',
            'total_price.numeric' => 'Total harga harus berupa angka',
            'total_price.min' => 'Total harga tidak boleh negatif',
        ]);

        Expense::create($validated);

        return redirect()->back()->with('success', 'Pengeluaran berhasil ditambahkan!');
    }

    /**
     * Update expense
     */
    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'nullable|string|max:100',
            'total_price' => 'required|numeric|min:0',
            'note' => 'nullable|string',
            'expense_date' => 'required|date',
        ], [
            'total_price.required' => 'Total harga wajib diisi',
            'total_price.numeric' => 'Total harga harus berupa angka',
            'total_price.min' => 'Total harga tidak boleh negatif',
        ]);

        $expense->update($validated);

        return redirect()->back()->with('success', 'Pengeluaran berhasil diupdate!');
    }

    /**
     * Delete expense
     */
    public function destroy(Expense $expense)
    {
        $expense->delete();

        return redirect()->back()->with('success', 'Pengeluaran berhasil dihapus!');
    }
}
