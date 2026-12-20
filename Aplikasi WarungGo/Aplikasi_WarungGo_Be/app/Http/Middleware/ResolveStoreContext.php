<?php

namespace App\Http\Middleware;

use App\Support\StoreContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan toko aktif untuk request ini berdasarkan user yang login.
 * Wajib dipasang SETELAH middleware autentikasi.
 */
class ResolveStoreContext
{
    public function handle(Request $request, Closure $next): Response
    {
        StoreContext::reset();
        StoreContext::setForUser($request->user());

        try {
            return $next($request);
        } finally {
            // Konteks tidak boleh terbawa ke request berikutnya (queue/octane).
            StoreContext::reset();
        }
    }
}
