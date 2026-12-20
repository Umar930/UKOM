<x-layouts.app title="Profil">
    <div class="max-w-4xl mx-auto">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-gray-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-gray-500">Kelola informasi profil dan keamanan akun Anda.</p>
        </div>

        <!-- Alert Messages -->
        @if(session('success'))
        <div class="mb-4 p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg">
            {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg">
            {{ session('error') }}
        </div>
        @endif

        @if($errors->any())
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Profile Card -->
        <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6 shadow-sm">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-6">
                <!-- Avatar with upload -->
                <div class="relative" x-data="{ photoPreview: null }">
                    @if($user->profile_photo)
                    <img src="{{ asset('storage/' . $user->profile_photo) }}" alt="{{ $user->name }}" class="w-24 h-24 rounded-full object-cover ring-4 ring-white shadow-lg" id="currentPhoto">
                    @else
                    <div class="w-24 h-24 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 text-3xl font-bold ring-4 ring-white shadow-lg" id="avatarPlaceholder">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                    @endif
                    
                    <!-- Photo Preview -->
                    <img x-show="photoPreview" :src="photoPreview" class="w-24 h-24 rounded-full object-cover ring-4 ring-white shadow-lg absolute inset-0" style="display: none;">
                    
                    <!-- Upload/Edit Button -->
                    <div class="absolute -bottom-1 -right-1 flex gap-1">
                        <form action="{{ route('profile.photo') }}" method="POST" enctype="multipart/form-data" id="photoForm">
                            @csrf
                            <label class="cursor-pointer inline-flex items-center justify-center w-8 h-8 bg-emerald-600 text-white rounded-full hover:bg-emerald-700 shadow-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <input
                                    type="file"
                                    name="profile_photo"
                                    accept="image/*"
                                    class="hidden"
                                    @change="
                                        const file = $event.target.files[0];
                                        if (!file) return;

                                        photoPreview = URL.createObjectURL(file);

                                        // Perkecil & kompres gambar sebelum upload agar tidak
                                        // melebihi batas upload server (foto kamera bisa > 2 MB).
                                        const input = $event.target;
                                        const img = new Image();
                                        const url = URL.createObjectURL(file);

                                        img.onload = () => {
                                            const maxDim = 1024;
                                            const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
                                            const canvas = document.createElement('canvas');
                                            canvas.width = Math.round(img.width * scale);
                                            canvas.height = Math.round(img.height * scale);
                                            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);

                                            canvas.toBlob((blob) => {
                                                URL.revokeObjectURL(url);
                                                if (!blob) { document.getElementById('photoForm').submit(); return; }

                                                const resized = new File([blob], 'profile_photo.jpg', { type: 'image/jpeg' });
                                                const dt = new DataTransfer();
                                                dt.items.add(resized);
                                                input.files = dt.files;

                                                document.getElementById('photoForm').submit();
                                            }, 'image/jpeg', 0.85);
                                        };

                                        img.onerror = () => { URL.revokeObjectURL(url); document.getElementById('photoForm').submit(); };
                                        img.src = url;
                                    "
                                >
                            </label>
                        </form>
                        @if($user->profile_photo)
                        <form action="{{ route('profile.photo.delete') }}" method="POST" onsubmit="return confirm('Hapus foto profil?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center w-8 h-8 bg-red-600 text-white rounded-full hover:bg-red-700 shadow-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                
                <!-- Info -->
                <div class="flex-1">
                    <h2 class="text-xl font-bold text-gray-900">{{ $user->name }}</h2>
                    <p class="text-gray-500">{{ $user->email }}</p>
                    <div class="mt-2 flex items-center gap-2">
                        @if($user->role == 'owner')
                        <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700">Owner</span>
                        @elseif($user->role == 'admin')
                        <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700">Admin</span>
                        @else
                        <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-emerald-100 text-emerald-700">Kasir</span>
                        @endif
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1"></span>
                            Aktif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Form Column -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Personal Information -->
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                    <div class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Informasi Personal</h3>
                        <p class="text-sm text-gray-500">Update informasi profil Anda</p>
                    </div>
                    
                    <form action="{{ route('profile.update') }}" method="POST" class="p-6 space-y-6">
                        @csrf
                        @method('PUT')
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                            <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+62 xxx xxxx xxxx" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password -->
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm">
                    <div class="p-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Ubah Password</h3>
                        <p class="text-sm text-gray-500">Pastikan akun Anda menggunakan password yang kuat</p>
                    </div>
                    
                    <form action="{{ route('profile.password') }}" method="POST" class="p-6 space-y-6">
                        @csrf
                        @method('PUT')
                        
                        <div x-data="{ showCurrent: false, showNew: false, showConfirm: false }" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password Saat Ini <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input :type="showCurrent ? 'text' : 'password'" 
                                        name="current_password" 
                                        required 
                                        placeholder="Masukkan password saat ini" 
                                        class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                    <button type="button" 
                                            @click="showCurrent = !showCurrent" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                        <svg x-show="!showCurrent" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        <svg x-show="showCurrent" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input :type="showNew ? 'text' : 'password'" 
                                        name="password" 
                                        required 
                                        minlength="8" 
                                        placeholder="Minimal 8 karakter" 
                                        class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                    <button type="button" 
                                            @click="showNew = !showNew" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                        <svg x-show="!showNew" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        <svg x-show="showNew" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                        </svg>
                                    </button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter, kombinasi huruf besar, huruf kecil, angka, dan simbol</p>

                                <x-password-strength name="password" confirm="password_confirmation" current="current_password" />
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input :type="showConfirm ? 'text' : 'password'" 
                                        name="password_confirmation" 
                                        required 
                                        placeholder="Ulangi password baru" 
                                        class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                    <button type="button" 
                                            @click="showConfirm = !showConfirm" 
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                                        <svg x-show="!showConfirm" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        <svg x-show="showConfirm" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-cloak>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                                    </svg>
                                    Update Password
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Two-Factor Authentication -->
                <div id="two-factor" class="bg-white rounded-lg border border-gray-200 shadow-sm scroll-mt-24">
                    <div class="p-4 border-b border-gray-200 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Two-Factor Authentication</h3>
                            <p class="text-sm text-gray-500">Amankan akun dengan Google Authenticator (TOTP)</p>
                        </div>
                        @if($user->two_factor_confirmed_at)
                            <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1.5"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-gray-100 text-gray-600">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400 mr-1.5"></span>
                                Nonaktif
                            </span>
                        @endif
                    </div>

                    <div class="p-6 space-y-5">
                        @if(session('two_factor_recovery_codes'))
                            <div class="p-4 bg-amber-50 border border-amber-200 rounded-lg">
                                <h4 class="text-sm font-semibold text-amber-900">Simpan Recovery Codes Ini</h4>
                                <p class="mt-1 text-xs text-amber-800">Setiap kode hanya bisa dipakai sekali. Simpan di tempat aman untuk login darurat jika ponsel hilang.</p>
                                <div class="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-amber-900">
                                    @foreach(session('two_factor_recovery_codes') as $recoveryCode)
                                        <span class="rounded bg-white/70 px-2 py-1 border border-amber-200">{{ $recoveryCode }}</span>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if($user->two_factor_confirmed_at)
                            <p class="text-sm text-gray-600">2FA aktif. Saat login, Anda akan diminta kode 6 digit dari aplikasi authenticator atau salah satu recovery code.</p>

                            <details class="rounded-lg border border-red-200 bg-red-50">
                                <summary class="cursor-pointer px-4 py-3 text-sm font-medium text-red-700">Nonaktifkan 2FA</summary>
                                <form action="{{ route('settings.2fa.disable') }}" method="POST" class="px-4 pb-4 space-y-3">
                                    @csrf
                                    @method('DELETE')
                                    <p class="text-xs text-red-700">Masukkan password akun Anda untuk menonaktifkan 2FA.</p>
                                    <input type="password" name="current_password" required autocomplete="current-password" placeholder="Password saat ini" class="w-full px-3 py-2 border border-red-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500">
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 text-sm font-medium">Nonaktifkan 2FA</button>
                                </form>
                            </details>
                        @elseif($twoFactorSecret)
                            <div class="rounded-xl border border-gray-200 bg-white p-4">
                                <p class="text-sm font-medium text-gray-900 mb-3 text-center">Scan QR Code ini dengan Google Authenticator</p>
                                <div class="mx-auto w-[220px] h-[220px] p-2 rounded-lg [&>svg]:w-full [&>svg]:h-full" style="background-color:#ffffff !important;">
                                    {!! $twoFactorQrSvg !!}
                                </div>
                                <p class="mt-3 text-xs text-gray-500 text-center">Tidak bisa scan? Masukkan secret ini secara manual:</p>
                                <p class="mt-1 break-all rounded-lg bg-gray-50 px-3 py-2 text-center font-mono text-sm text-gray-800">{{ $twoFactorSecret }}</p>
                            </div>

                            <form action="{{ route('settings.2fa.confirm') }}" method="POST" class="space-y-3">
                                @csrf
                                <label class="block text-sm font-medium text-gray-700">Masukkan kode 6 digit dari aplikasi authenticator</label>
                                <input type="text" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="123456" class="w-full px-3 py-2 text-center tracking-[0.4em] font-mono text-lg border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">Aktifkan 2FA</button>
                            </form>
                        @else
                            <p class="text-sm text-gray-600">2FA belum aktif. Setelah diaktifkan, login web akan meminta kode 6 digit dari Google Authenticator, Authy, atau Microsoft Authenticator.</p>
                            <form action="{{ route('settings.2fa.enable') }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                    </svg>
                                    Aktifkan 2FA
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Sidebar Column -->
            <div class="space-y-6">
                <!-- Account Info -->
                <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Informasi Akun</h3>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Role</span>
                            @if($user->role == 'owner')
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700">Owner</span>
                            @elseif($user->role == 'admin')
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700">Admin</span>
                            @else
                            <span class="inline-flex px-2 py-1 text-xs font-medium rounded-full bg-emerald-100 text-emerald-700">Kasir</span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Status</span>
                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500 mr-1"></span>
                                Aktif
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Bergabung</span>
                            <span class="text-sm text-gray-900" data-regional-date="{{ $user->created_at->toIso8601String() }}" data-regional-date-format="date">{{ $user->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="flex items-center justify-between py-2">
                            <span class="text-sm text-gray-500">ID User</span>
                            <span class="text-sm text-gray-900 font-mono">{{ $user->id }}</span>
                        </div>
                    </div>
                </div>

                                <!-- Store Info (if available) -->
                @if($store)
                <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Toko / Warung Saya</h3>
                    @if(in_array(auth()->user()->role, ['owner', 'admin']))
                    <form action="{{ route('profile.store') }}" method="POST" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Toko / Warung</label>
                            <input type="text" name="store_name" value="{{ old('store_name', $store->store_name) }}" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('address', $store->address) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Telepon</label>
                            <input type="tel" name="phone" value="{{ old('phone', $store->phone) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kategori Bisnis</label>
                            <select name="category" class="form-select w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="Toko Kelontong & Sembako" {{ old('category', $store->category) == 'Toko Kelontong & Sembako' ? 'selected' : '' }}>Toko Kelontong & Sembako</option>
                                <option value="Warung Kelontong & Sembako" {{ old('category', $store->category) == 'Warung Kelontong & Sembako' ? 'selected' : '' }}>Warung Kelontong & Sembako</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jam Operasional</label>
                            <input type="text" name="operational_hours" value="{{ old('operational_hours', $store->operational_hours) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500" placeholder="Contoh: Senin-Sabtu 07.00 - 21.00, Minggu 08.00 - 17.00">
                            <p class="mt-1 text-xs text-gray-500">Tulis jam operasional sesuai kondisi warung Anda.</p>
                        </div>
                        <div class="pt-2">
                            <button type="submit" class="w-full justify-center inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                                Simpan Informasi Toko
                            </button>
                        </div>
                    </form>
                    @else
                    <div class="space-y-4">
                        <div class="flex items-center justify-between py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Nama Toko</span>
                            <span class="text-sm text-gray-900 font-medium">{{ $store->store_name }}</span>
                        </div>
                        @if($store->address)
                        <div class="flex items-start justify-between py-2 border-b border-gray-100">
                            <span class="text-sm text-gray-500">Alamat</span>
                            <span class="text-sm text-gray-900 text-right max-w-[200px]">{{ $store->address }}</span>
                        </div>
                        @endif
                        @if($store->phone)
                        <div class="flex items-center justify-between py-2">
                            <span class="text-sm text-gray-500">Telepon</span>
                            <span class="text-sm text-gray-900">{{ $store->phone }}</span>
                        </div>
                        @endif
                        @if($store->category)
                        <div class="flex items-center justify-between py-2">
                            <span class="text-sm text-gray-500">Kategori Bisnis</span>
                            <span class="text-sm text-gray-900">{{ $store->category }}</span>
                        </div>
                        @endif
                        @if($store->operational_hours)
                        <div class="flex items-center justify-between py-2">
                            <span class="text-sm text-gray-500">Jam Operasional</span>
                            <span class="text-sm text-gray-900">{{ $store->operational_hours }}</span>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>
                @endif
                <!-- Quick Links -->
                <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Tautan Cepat</h3>
                    <div class="space-y-2">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 p-2 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                            <span class="text-sm font-medium">Dashboard</span>
                        </a>
                        @if(auth()->user()->role === 'admin')
                        <a href="{{ route('settings') }}" class="flex items-center gap-2 p-2 text-gray-600 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span class="text-sm font-medium">Pengaturan</span>
                        </a>
                        @endif
                        <form action="{{ route('logout') }}" method="POST" class="w-full">
                            @csrf
                            <button type="submit" class="flex items-center gap-2 p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors w-full text-left">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                                <span class="text-sm font-medium">Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>


