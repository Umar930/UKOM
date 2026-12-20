<?php

namespace App\Http\Controllers\API;

use App\Http\Requests\Expense\StoreExpenseRequest;
use App\Http\Requests\Expense\UpdateExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends BaseController
{
    /**
     * Get all expenses
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        $query = Expense::query();

        // Filter by date range
        if ($request->has('date_from') && $request->has('date_to')) {
            $query->byDateRange($request->date_from, $request->date_to);
        }

        // Filter by specific date
        if ($request->has('date')) {
            $query->whereDate('expense_date', $request->date);
        }

        // Search by title
        if ($request->has('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        $expenses = $query->orderBy('expense_date', 'desc')->paginate($perPage);

        return $this->successResponse($expenses);
    }

    /**
     * Create expense
     * 
     * @param StoreExpenseRequest $request
     * @return JsonResponse
     */
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $expense = Expense::create([
            'title' => $request->title,
            'amount' => $request->amount,
            'total_price' => $request->total_price,
            'note' => $request->note,
            'expense_date' => $request->expense_date ?? now(),
        ]);

        return $this->createdResponse($expense, 'Pengeluaran berhasil dibuat');
    }

    /**
     * Get expense detail
     * 
     * @param Expense $expense
     * @return JsonResponse
     */
    public function show(Expense $expense): JsonResponse
    {
        if ($denied = $this->ensureSameStore($expense)) {
            return $denied;
        }

        return $this->successResponse($expense);
    }

    /**
     * Update expense
     * 
     * @param UpdateExpenseRequest $request
     * @param Expense $expense
     * @return JsonResponse
     */
    public function update(UpdateExpenseRequest $request, Expense $expense): JsonResponse
    {
        if ($denied = $this->ensureSameStore($expense)) {
            return $denied;
        }

        $expense->update($request->validated());

        return $this->successResponse($expense, 'Pengeluaran berhasil diperbarui');
    }

    /**
     * Delete expense
     * 
     * @param Expense $expense
     * @return JsonResponse
     */
    public function destroy(Expense $expense): JsonResponse
    {
        if ($denied = $this->ensureSameStore($expense)) {
            return $denied;
        }

        $expense->delete();

        return $this->successResponse(null, 'Pengeluaran berhasil dihapus');
    }

    /**
     * Get today's expenses
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function today(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 15);

        $expenses = Expense::today()
            ->orderBy('expense_date', 'desc')
            ->paginate($perPage);

        return $this->successResponse($expenses);
    }
}
