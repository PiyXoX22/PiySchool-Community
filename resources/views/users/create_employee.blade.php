{{--
    Create Employee & Staff Account Page
    Purpose: Form page for creating a new non-teaching staff or administrative employee account with an assigned RBAC role.
    Key Variables:
      - old(...): Preserves previously submitted form inputs upon validation failure.
      - $errors: Laravel ViewErrorBag containing field validation errors.
    Main User Actions:
      - Enter employee full name, email, and international-formatted WhatsApp/phone number.
      - Set and confirm account password (with Alpine.js show/hide toggles).
      - Select an employee role (Admin, Akademik, Pustakawan, or Petugas Arsip) and submit.
--}}
@extends('layouts.app')

@section('content')

    {{-- International Telephone Input (intl-tel-input) CDN Styles & Script --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/css/intlTelInput.css">
    <style>
        .iti { width: 100%; display: block; }
        .iti__flag { background-image: url("https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/img/flags.png"); }
        @media (min-resolution: 2x) { .iti__flag { background-image: url("https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/img/flags@2x.png"); } }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/js/intlTelInput.min.js"></script>

    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Tambah Karyawan & Staf</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <a href="{{ route('users.index-employee') }}" class="hover:text-primary transition-colors">Karyawan</a>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Tambah Karyawan</span>
            </div>
        </div>

        {{-- Employee Creation Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            <form method="POST" action="{{ route('users.store-employee') }}">
                @csrf
                <div class="p-6 space-y-5">

                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Akun Karyawan</h3>

                    {{-- Full Name Field --}}
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Masukan nama lengkap karyawan"
                            class="w-full bg-white dark:bg-slate-800 border @error('name') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email Address Field --}}
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Contoh: staff@sekolah.sch.id"
                            class="w-full bg-white dark:bg-slate-800 border @error('email') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Phone / WhatsApp Field with International Dial Code Picker --}}
                    <div>
                        <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nomor Telepon / WhatsApp <span class="text-red-500">*</span></label>
                        <div class="relative w-full">
                            <input type="tel" id="iti-phone-input" placeholder="8123456789" required
                                class="w-full bg-white dark:bg-slate-800 border @error('phone') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono"
                                style="padding-left: 85px !important;">
                            <input type="hidden" name="phone" id="iti-hidden-phone" value="{{ old('phone') }}" required>
                        </div>
                        {{-- Phone Input Initialization & Normalization Script --}}
                        <script>
                            // Delay initialization slightly so external intl-tel-input CDN assets are ready
                            setTimeout(function() {
                                var input = document.getElementById("iti-phone-input");
                                var hidden = document.getElementById("iti-hidden-phone");
                                if (window.intlTelInput && input) {
                                    // Initialize country code selector defaulting to Indonesia (+62)
                                    var iti = window.intlTelInput(input, {
                                        initialCountry: "id",
                                        separateDialCode: true,
                                        utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/js/utils.js"
                                    });
                                    // Restore previously submitted phone number if validation failed
                                    if(hidden.value) iti.setNumber('+' + hidden.value);
                                    // Sync full E.164 digits (without '+' or spaces) into the hidden form field
                                    var updateHidden = function() {
                                        var raw = iti.getNumber();
                                        hidden.value = raw.replace(/\D/g, ''); 
                                    };
                                    // Re-sync hidden field whenever user types or switches country code
                                    input.addEventListener('input', updateHidden);
                                    input.addEventListener('countrychange', updateHidden);
                                }
                            }, 500);
                        </script>
                        @error('phone')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password Field with Alpine.js Visibility Toggle --}}
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Password <span class="text-red-500">*</span></label>
                        <div class="relative w-full" x-data="{ showPassword: false }">
                            <input :type="showPassword ? 'text' : 'password'" name="password" id="password" placeholder="Masukan password"
                                class="w-full bg-white dark:bg-slate-800 border @error('password') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 pr-10 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono">
                            <button type="button" @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors focus:outline-none"
                                tabindex="-1" aria-label="Toggle password visibility">
                                <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showPassword" x-cloak class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password Confirmation Field with Alpine.js Visibility Toggle --}}
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Konfirmasi Password <span class="text-red-500">*</span></label>
                        <div class="relative w-full" x-data="{ showConfirm: false }">
                            <input :type="showConfirm ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" placeholder="Ulangi password"
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 pr-10 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono">
                            <button type="button" @click="showConfirm = !showConfirm"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors focus:outline-none"
                                tabindex="-1" aria-label="Toggle password confirmation visibility">
                                <svg x-show="!showConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showConfirm" x-cloak class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Application Role Selector --}}
                    <div>
                        <label for="role" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Hak Akses Aplikasi <span class="text-red-500">*</span></label>
                        <select name="role" id="role"
                            class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                            <option value="Admin" @selected(old('role') === 'Admin')>Admin Sekolah / Tata Usaha</option>
                            <option value="Akademik" @selected(old('role') === 'Akademik')>Staf Akademik / Kurikulum</option>
                            <option value="Pustakawan" @selected(old('role') === 'Pustakawan')>Pustakawan (Perpustakaan)</option>
                            <option value="Petugas Arsip" @selected(old('role') === 'Petugas Arsip')>Petugas Arsip &amp; Surat TU</option>
                        </select>
                        @error('role')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Form Action Buttons (Cancel & Submit) --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('users.index-employee') }}"
                        class="flex items-center justify-center gap-2 px-3.5 h-10 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                        Batal
                    </a>
                    <button type="submit"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-xs sm:text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        Simpan
                    </button>
                </div>
            </form>
        </div>

    </div>

@endsection
