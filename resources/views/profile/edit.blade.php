{{--
    User Profile Edit Page
    Purpose: Allows the authenticated user to review their account summary, update personal/contact details, and optionally change their password.
    Key Variables:
      - $user: Currently authenticated User model instance.
      - $school: Associated School model instance (nullable).
      - $errors: Laravel ViewErrorBag containing validation error messages.
    Main User Actions:
      - View account status, join date, school affiliation, and referral code.
      - Update full name, email address, and WhatsApp/phone number for 2FA OTP.
      - Enter current and new password (with Alpine.js show/hide toggles) and save changes.
--}}
@extends('layouts.app')

@section('title', 'Edit Profil - ' . config('app.name', 'ERP School'))

@section('content')
<div class="p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto space-y-6">

    {{-- Page Header & Breadcrumb Navigation --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100">Edit Profil</h1>
        </div>
        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors font-medium">Dashboard</a>
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Profil Saya</span>
        </div>
    </div>



    {{-- Validation Error Summary Alert --}}
    @if($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50/80 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 flex items-start gap-3 text-rose-800 dark:text-rose-200 transition animate-fade-in shadow-sm">
            <div class="w-8 h-8 rounded-xl bg-rose-500/10 dark:bg-rose-500/20 flex items-center justify-center flex-shrink-0 text-rose-600 dark:text-rose-400 mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
            <div class="flex-1">
                <p class="text-sm font-semibold">Terdapat beberapa kesalahan input:</p>
                <ul class="text-xs text-rose-700 dark:text-rose-300 mt-1 list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Two-Column Profile Layout (Summary Card & Edit Forms) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Left Column: User Profile Summary & Security Tips --}}
        <div class="space-y-6">
            {{-- User Summary Card --}}
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 relative overflow-hidden">
                {{-- Decorative background glow --}}
                <div class="absolute -top-12 -right-12 w-36 h-36 rounded-full opacity-10 blur-2xl pointer-events-none" :class="accentClasses[accentColor].bg"></div>

                <div class="flex flex-col items-center text-center">
                    {{-- Profile Avatar with User Initial & Active Indicator --}}
                    <div class="relative group mb-4">
                        <div class="w-24 h-24 rounded-3xl overflow-hidden ring-4 ring-slate-100 dark:ring-slate-800 shadow-lg flex items-center justify-center text-white text-3xl font-black transition transform group-hover:scale-105"
                            :class="accentClasses[accentColor].bg">
                            {{ strtoupper(substr($user->name ?? 'A', 0, 1)) }}
                        </div>
                        <div class="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-emerald-500 border-2 border-white dark:border-slate-900 flex items-center justify-center text-white shadow-sm" title="Akun Aktif">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor" class="w-3.5 h-3.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        </div>
                    </div>

                    <h2 class="text-lg font-bold text-slate-800 dark:text-slate-100 tracking-tight">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 break-all">{{ $user->email }}</p>

                    {{-- School Affiliation Badge --}}
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-1.5">
                        @if($school)
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-200/60 dark:border-purple-800/50">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.333A48.42 48.42 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.583V21" />
                                </svg>
                                {{ $school->name }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Account Metadata List (Status, Join Date, Referral Code) --}}
                <div class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-800 space-y-3.5 text-xs">
                    <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                        <span class="text-slate-400 dark:text-slate-500">Status Akun</span>
                        <span class="font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            {{ ucfirst($user->status ?? 'active') }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                        <span class="text-slate-400 dark:text-slate-500">Bergabung Sejak</span>
                        <span class="font-medium text-slate-700 dark:text-slate-300">
                            {{ $user->created_at ? $user->created_at->translatedFormat('d F Y') : '-' }}
                        </span>
                    </div>
                    @if($user->referral_code)
                        <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                            <span class="text-slate-400 dark:text-slate-500">Kode Referral</span>
                            <span class="font-mono font-bold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md">
                                {{ $user->referral_code }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Account Security Tips Card --}}
            <div class="bg-slate-50 dark:bg-slate-800/40 rounded-3xl p-5 border border-slate-100 dark:border-slate-800/60">
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200">Tips Keamanan Akun</h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                            Pastikan nomor WhatsApp Anda aktif untuk verifikasi OTP 2FA saat masuk ke sistem. Gunakan kombinasi kata sandi unik minimal 8 karakter.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Profile & Password Update Form --}}
        <div class="lg:col-span-2 space-y-6">
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PUT')

                {{-- Card 1: Personal Information Fields --}}
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 sm:p-7 space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Informasi Pribadi</h3>
                            <p class="text-xs text-slate-400 dark:text-slate-500">Perbarui identitas profil dan kontak Anda.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        {{-- Full Name Field --}}
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nama Lengkap <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                                    placeholder="Masukkan nama lengkap Anda"
                                    class="w-full bg-slate-50/50 dark:bg-slate-800/60 border @error('name') border-rose-400 dark:border-rose-500 @else border-slate-200 dark:border-slate-700 @enderror rounded-2xl py-2.5 px-4 text-xs sm:text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                            </div>
                            @error('name')
                                <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Email Address Field --}}
                        <div>
                            <label for="email" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Alamat Email <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required
                                    placeholder="email@sekolah.sch.id"
                                    class="w-full bg-slate-50/50 dark:bg-slate-800/60 border @error('email') border-rose-400 dark:border-rose-500 @else border-slate-200 dark:border-slate-700 @enderror rounded-2xl py-2.5 px-4 text-xs sm:text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                            </div>
                            @error('email')
                                <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- WhatsApp / Phone Number Field (Used for 2FA OTP) --}}
                        <div>
                            <label for="phone" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Nomor WhatsApp / HP
                            </label>
                            <div class="relative">
                                <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}"
                                    placeholder="Contoh: 081234567890"
                                    class="w-full bg-slate-50/50 dark:bg-slate-800/60 border @error('phone') border-rose-400 dark:border-rose-500 @else border-slate-200 dark:border-slate-700 @enderror rounded-2xl py-2.5 px-4 text-xs sm:text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                            </div>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 block">Digunakan untuk pengiriman kode OTP 2FA saat login.</span>
                            @error('phone')
                                <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        @if($school)
                            {{-- School Institution Field (Read-Only) --}}
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Instansi Sekolah
                                </label>
                                <input type="text" value="{{ $school->name }}" disabled readonly
                                    class="w-full bg-slate-100 dark:bg-slate-800/30 border border-slate-200/80 dark:border-slate-700/60 rounded-2xl py-2.5 px-4 text-xs sm:text-sm text-slate-500 dark:text-slate-400 cursor-not-allowed font-medium">
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Card 2: Security & Optional Password Change --}}
                <div class="mt-6 bg-white dark:bg-slate-900 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm p-6 sm:p-7 space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Keamanan & Kata Sandi</h3>
                            <p class="text-xs text-slate-400 dark:text-slate-500">Kosongkan kolom ini jika Anda tidak ingin mengubah password akun.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        {{-- Current Password Field (with Alpine.js show/hide toggle) --}}
                        <div>
                            <label for="current_password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Kata Sandi Saat Ini
                            </label>
                            <div class="relative w-full" x-data="{ show: false }">
                                <input :type="show ? 'text' : 'password'" type="password" name="current_password" id="current_password" autocomplete="current-password" data-has-toggle="true"
                                    placeholder="Masukkan password saat ini untuk konfirmasi"
                                    class="w-full bg-slate-50/50 dark:bg-slate-800/60 border @error('current_password') border-rose-400 dark:border-rose-500 @else border-slate-200 dark:border-slate-700 @enderror rounded-2xl py-2.5 px-4 pr-11 text-xs sm:text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                                <button type="button" @click="show = !show"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors focus:outline-none"
                                    tabindex="-1" aria-label="Toggle password visibility">
                                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5 text-indigo-600 dark:text-indigo-400">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            {{-- New Password Field (with Alpine.js show/hide toggle) --}}
                            <div>
                                <label for="password" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Kata Sandi Baru
                                </label>
                                <div class="relative w-full" x-data="{ show: false }">
                                    <input :type="show ? 'text' : 'password'" type="password" name="password" id="password" autocomplete="new-password" data-has-toggle="true"
                                        placeholder="Minimal 8 karakter"
                                        class="w-full bg-slate-50/50 dark:bg-slate-800/60 border @error('password') border-rose-400 dark:border-rose-500 @else border-slate-200 dark:border-slate-700 @enderror rounded-2xl py-2.5 px-4 pr-11 text-xs sm:text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                                    <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors focus:outline-none"
                                        tabindex="-1" aria-label="Toggle password visibility">
                                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5 text-indigo-600 dark:text-indigo-400">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Confirm New Password Field (with Alpine.js show/hide toggle) --}}
                            <div>
                                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                    Konfirmasi Kata Sandi Baru
                                </label>
                                <div class="relative w-full" x-data="{ show: false }">
                                    <input :type="show ? 'text' : 'password'" type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" data-has-toggle="true"
                                        placeholder="Ulangi kata sandi baru"
                                        class="w-full bg-slate-50/50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-2xl py-2.5 px-4 pr-11 text-xs sm:text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                                    <button type="button" @click="show = !show"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors focus:outline-none"
                                        tabindex="-1" aria-label="Toggle password visibility">
                                        <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-5 h-5 text-indigo-600 dark:text-indigo-400">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Action Bar (Cancel & Save Changes) --}}
                <div class="mt-6 bg-white dark:bg-slate-900 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-sm p-4 sm:p-5 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <span class="text-xs text-slate-400 dark:text-slate-500 text-center sm:text-left">
                        Perubahan informasi akun akan langsung disinkronkan ke seluruh sesi Anda.
                    </span>
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <a href="{{ route('dashboard') }}"
                            class="flex-1 sm:flex-none text-center px-5 py-2.5 rounded-2xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs sm:text-sm font-semibold transition active:scale-95">
                            Batal
                        </a>
                        <button type="submit"
                            class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-6 py-2.5 rounded-2xl text-white text-xs sm:text-sm font-semibold shadow-md hover:shadow-lg transition-all duration-200 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" class="w-4 h-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

    </div>

</div>
@endsection
