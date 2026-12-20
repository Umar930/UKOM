<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;

/**
 * Manajemen metode pembayaran (khusus admin pusat).
 * Sebelumnya halaman ini menumpang di halaman Settings.
 */
class PaymentMethodController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $paymentMethods = PaymentMethod::query()
            ->withCount('transactions')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('method_name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%');
            })
            ->orderBy('method_name')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => PaymentMethod::count(),
            'used' => PaymentMethod::has('transactions')->count(),
        ];

        return view('pages.admin.payment-methods', compact('paymentMethods', 'stats', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'method_name' => 'required|string|max:255|unique:payment_methods,method_name',
            'code' => 'nullable|string|max:50',
            'icon_url' => 'nullable|string|max:255',
        ], [
            'method_name.required' => 'Nama metode pembayaran wajib diisi.',
            'method_name.unique' => 'Nama metode pembayaran sudah ada.',
        ]);

        $method = PaymentMethod::create($validated);

        ActivityLogger::log(
            'payment_method.created',
            'Menambahkan metode pembayaran: ' . $method->method_name,
            subject: $method
        );

        return redirect()->route('payment-methods')->with(
            'success',
            'Metode pembayaran "' . $method->method_name . '" berhasil ditambahkan.'
        );
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $validated = $request->validate([
            'method_name' => 'required|string|max:255|unique:payment_methods,method_name,' . $paymentMethod->id,
            'code' => 'nullable|string|max:50',
            'icon_url' => 'nullable|string|max:255',
        ], [
            'method_name.required' => 'Nama metode pembayaran wajib diisi.',
            'method_name.unique' => 'Nama metode pembayaran sudah ada.',
        ]);

        $paymentMethod->update($validated);

        ActivityLogger::log(
            'payment_method.updated',
            'Memperbarui metode pembayaran: ' . $paymentMethod->method_name,
            subject: $paymentMethod
        );

        return redirect()->route('payment-methods')->with(
            'success',
            'Metode pembayaran "' . $paymentMethod->method_name . '" berhasil diperbarui.'
        );
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        if ($paymentMethod->transactions()->count() > 0) {
            return redirect()->route('payment-methods')->with(
                'error',
                'Metode pembayaran "' . $paymentMethod->method_name . '" tidak bisa dihapus karena sudah dipakai transaksi.'
            );
        }

        $name = $paymentMethod->method_name;
        $paymentMethod->delete();

        ActivityLogger::log(
            'payment_method.deleted',
            'Menghapus metode pembayaran: ' . $name,
            subject: $paymentMethod
        );

        return redirect()->route('payment-methods')->with('success', 'Metode pembayaran "' . $name . '" berhasil dihapus.');
    }
}
