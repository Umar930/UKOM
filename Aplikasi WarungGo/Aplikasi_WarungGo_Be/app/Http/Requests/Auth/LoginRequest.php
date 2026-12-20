<?php

namespace App\Http\Requests\Auth;

use App\Services\RecaptchaService;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:6'],
            // Captcha Google reCAPTCHA dari aplikasi (single use, diverifikasi ke Google)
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
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 6 karakter',
            'captcha_token.required' => 'Silakan centang verifikasi "Saya bukan robot" terlebih dahulu.',
        ];
    }
}
