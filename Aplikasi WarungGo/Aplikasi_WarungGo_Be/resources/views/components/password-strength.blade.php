@props([
    'name' => 'password',
    'confirm' => null,
    'current' => null,
    'label' => 'Kekuatan Password',
])

{{--
    Indikator kekuatan password (3 level: Lemah / Sedang / Tinggi) + validasi klien.
    Logika skor identik dengan aplikasi Android (utils/PasswordStrength.kt & AuthValidator.kt):

      +1 panjang >= 8
      +1 panjang >= 12
      +1 huruf besar DAN huruf kecil
      +1 angka (0-9)
      +1 simbol ([^A-Za-z0-9])

      Lemah  : panjang < 8 ATAU skor <= 2
      Sedang : panjang >= 8 DAN skor 3/4
      Tinggi : panjang >= 12 DAN skor == 5

    Pemakaian:
      <x-password-strength name="password" confirm="password_confirmation" />
      <x-password-strength name="password" confirm="password_confirmation" current="current_password" />
--}}

@php
    $attributes = $attributes->merge(['class' => 'mt-2']);
@endphp

<div {{ $attributes }}
     data-password-strength
     data-password-input="{{ $name }}"
     data-confirm-input="{{ $confirm }}"
     data-current-input="{{ $current }}">
    <div class="flex items-center justify-between text-xs">
        <span class="text-gray-500">{{ $label }}:</span>
        <span class="font-semibold text-gray-400" data-strength-label>&mdash;</span>
    </div>

    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-gray-200">
        <div class="h-full w-0 rounded-full transition-all duration-300"
             style="background-color: #E5E7EB"
             data-strength-bar></div>
    </div>

    <p class="mt-1 hidden text-xs text-red-600" data-strength-error></p>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                // ===== Aturan skor (harus sama dengan Android) =====
                const MIN_LENGTH = 8;
                const STRONG_LENGTH = 12;

                function scorePassword(password) {
                    if (!password) return 0;
                    let score = 0;
                    if (password.length >= MIN_LENGTH) score++;
                    if (password.length >= STRONG_LENGTH) score++;
                    if (/[A-Z]/.test(password) && /[a-z]/.test(password)) score++;
                    if (/[0-9]/.test(password)) score++;
                    if (/[^A-Za-z0-9]/.test(password)) score++;
                    return score;
                }

                function strengthOf(password) {
                    if (!password) return { label: '', color: '#E5E7EB', progress: 0 };

                    const score = scorePassword(password);
                    // Tinggi WAJIB dievaluasi sebelum Sedang agar tidak tertahan di "Sedang"
                    if (password.length < MIN_LENGTH || score <= 2) {
                        return { label: 'Lemah', color: '#EF4444', progress: 33 };
                    }
                    if (password.length >= STRONG_LENGTH && score === 5) {
                        return { label: 'Tinggi', color: '#10B981', progress: 100 };
                    }
                    return { label: 'Sedang', color: '#F59E0B', progress: 66 };
                }

                function validatePolicy(password) {
                    if (!password) return 'Password tidak boleh kosong';
                    if (password.length < MIN_LENGTH) return 'Password minimal 8 karakter';
                    if (!/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password)) {
                        return 'Password harus mengandung huruf besar, huruf kecil, dan angka';
                    }
                    return null;
                }

                function initStrengthWidgets() {
                    document.querySelectorAll('[data-password-strength]').forEach(function (widget) {
                        const passwordName = widget.dataset.passwordInput;
                        const confirmName = widget.dataset.confirmInput;
                        const currentName = widget.dataset.currentInput;

                        const form = widget.closest('form');
                        if (!form || !passwordName) return;

                        const passwordInput = form.querySelector('[name="' + passwordName + '"]');
                        if (!passwordInput) return;

                        const confirmInput = confirmName ? form.querySelector('[name="' + confirmName + '"]') : null;
                        const currentInput = currentName ? form.querySelector('[name="' + currentName + '"]') : null;

                        const labelEl = widget.querySelector('[data-strength-label]');
                        const barEl = widget.querySelector('[data-strength-bar]');
                        const errorEl = widget.querySelector('[data-strength-error]');

                        // Jangan pasang dua kali
                        if (passwordInput.dataset.strengthBound === '1') return;
                        passwordInput.dataset.strengthBound = '1';

                        function firstError() {
                            const password = passwordInput.value;
                            const reuseMessage = 'Password baru tidak boleh sama dengan password lama';

                            // Field password opsional (mis. edit user): jangan paksa validasi saat kosong
                            if (!password && !(confirmInput && confirmInput.value)) return null;

                            const policyError = validatePolicy(password);

                            if (currentInput && currentInput.value && password && currentInput.value === password) {
                                return reuseMessage;
                            }
                            if (policyError) return policyError;
                            if (confirmInput && confirmInput.value && confirmInput.value !== password) {
                                return 'Konfirmasi password tidak cocok';
                            }
                            return null;
                        }

                        function render() {
                            const password = passwordInput.value;
                            const strength = strengthOf(password);

                            if (labelEl) {
                                labelEl.textContent = strength.label || '—';
                                labelEl.style.color = strength.color;
                            }
                            if (barEl) {
                                barEl.style.width = strength.progress + '%';
                                barEl.style.backgroundColor = strength.color;
                            }

                            const error = password || (confirmInput && confirmInput.value) ? firstError() : null;
                            if (errorEl) {
                                errorEl.textContent = error || '';
                                errorEl.classList.toggle('hidden', !error);
                            }

                            passwordInput.classList.toggle('border-red-500', !!error);
                            if (confirmInput) {
                                const mismatch = !!confirmInput.value && confirmInput.value !== password;
                                confirmInput.classList.toggle('border-red-500', mismatch || !!error);
                            }

                            passwordInput.setCustomValidity(error && password ? error : '');
                        }

                        passwordInput.addEventListener('input', render);
                        if (confirmInput) confirmInput.addEventListener('input', render);
                        if (currentInput) currentInput.addEventListener('input', render);

                        // Blokir submit bila masih ada error validasi
                        form.addEventListener('submit', function (event) {
                            const error = firstError();
                            if (error) {
                                event.preventDefault();
                                render();
                                passwordInput.reportValidity();
                            }
                        });

                        render();
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initStrengthWidgets);
                } else {
                    initStrengthWidgets();
                }
            })();
        </script>
    @endpush
@endonce
