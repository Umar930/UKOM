<?php

namespace App\Http\Requests\Auth;

use App\Services\RecaptchaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            // Role tidak lagi dipilih di aplikasi; register selalu membuat owner.
            'role' => ['nullable', 'string', 'in:owner'],
            'store_name' => ['nullable', 'string', 'max:150'],
            'store_address' => ['nullable', 'string'],
            'store_phone' => ['nullable', 'string', 'max:20'],
            'store_category' => ['nullable', 'string', 'max:100'],
            'operational_hours' => ['nullable', 'string', 'max:100'],
            // Captcha Google reCAPTCHA (single use, diverifikasi ke Google)
            'captcha_token' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! RecaptchaService::verify(is_string($value) ? $value : null, $this->ip())) {
                        $fail('Verifikasi captcha tidak valid atau sudah kedaluwarsa. Silakan centang ulang.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi',
            'name.max' => 'Nama maksimal 100 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak cocok',
            'store_name.max' => 'Nama warung maksimal 150 karakter',
            'role.in' => 'Register hanya tersedia untuk owner warung',
            'captcha_token.required' => 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.',
        ];
    }
}
