<x-layouts.auth title="Verifikasi OTP">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex justify-center">
            <div class="flex items-center justify-center w-14 h-14 bg-emerald-600 rounded-2xl shadow-lg">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                </svg>
            </div>
        </div>
        <h2 class="mt-6 text-center text-3xl font-bold tracking-tight text-gray-900">
            Verifikasi Kode OTP
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Langkah 2 dari 3 &mdash; Kode dikirim ke <span class="font-semibold">{{ $email }}</span>
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-6 shadow-xl rounded-2xl sm:px-10 border border-gray-200">
            <div class="mb-6 flex items-center justify-center gap-2">
                <span class="h-1.5 w-6 rounded-full bg-emerald-600"></span>
                <span class="h-1.5 w-10 rounded-full bg-emerald-600"></span>
                <span class="h-1.5 w-6 rounded-full bg-gray-200"></span>
            </div>

            @if (session('status'))
                <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg">
                    <p class="text-sm font-medium text-emerald-800">{{ session('status') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <div class="flex items-center gap-2 text-red-800">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="text-sm font-medium">{{ $errors->first() }}</span>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.verify.submit') }}" class="space-y-6">
                @csrf

                <div>
                    <label for="otp_code" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Kode OTP (6 digit)
                    </label>
                    <input
                        type="text"
                        id="otp_code"
                        name="otp_code"
                        value="{{ old('otp_code') }}"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        maxlength="6"
                        autocomplete="one-time-code"
                        placeholder="______"
                        required
                        autofocus
                        class="block w-full text-center text-2xl font-bold tracking-[0.6em] py-3 text-gray-900 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 @error('otp_code') border-red-500 @enderror"
                    >
                    <p class="mt-2 text-xs text-gray-500">Kode berlaku selama 5 menit.</p>
                </div>

                <button
                    type="submit"
                    class="relative w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-all duration-200"
                >
                    Verifikasi Kode
                </button>
            </form>

            <div class="mt-6 flex flex-col items-center gap-2 text-sm">
                <a href="{{ route('password.request') }}" class="font-semibold text-emerald-700 hover:text-emerald-800">
                    Kirim ulang kode (masukkan email lagi)
                </a>
                <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-800">Kembali ke Login</a>
            </div>
        </div>
    </div>
</x-layouts.auth>
