{{-- 
    View: app\Modules\Academic\Views\students\create.blade.php
    Purpose: Form page to create a new record of students in the Academic module (validation errors appear under each field).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    <!-- intl-tel-input CDNs -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/css/intlTelInput.css">
    <style>
        .iti { width: 100%; display: block; }
        .iti__flag { background-image: url("https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/img/flags.png"); }
        @media (min-resolution: 2x) { .iti__flag { background-image: url("https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/img/flags@2x.png"); } }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/js/intlTelInput.min.js"></script>

    <div class="p-4 sm:p-6 lg:p-8" x-data="{ tab: 'manual', showImportModal: false }">

        {{-- Header & Breadcrumb --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Tambah Siswa</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('students.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Siswa</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Tambah</span>
            </div>
        </div>



        {{-- Form Card Wrapper --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            
            {{-- Navigation Tab / Mode Selection Header --}}
            <div class="p-4 bg-slate-50/50 dark:bg-slate-800/30 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-1 bg-slate-200/70 dark:bg-slate-800 p-1 rounded-xl">
                    <button type="button" @click="tab = 'manual'" 
                        :class="tab === 'manual' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                        </svg>
                        <span>Input Manual</span>
                    </button>
                    <button type="button" @click="tab = 'import'" 
                        :class="tab === 'import' ? 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 text-emerald-600">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V3m0 0L7.5 7.5M12 3l4.5 4.5M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5" />
                        </svg>
                        <span>Import Excel</span>
                    </button>
                </div>

                {{-- Download Template Button --}}
                <a href="{{ route('students.template') }}" 
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Download Template</span>
                </a>
            </div>

            {{-- TAB 1: FORM INPUT MANUAL --}}
            <div x-show="tab === 'manual'">
                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                <form method="POST" action="{{ route('students.store') }}">
                    {{-- CSRF token: protects this form against cross-site request forgery. --}}
                    @csrf
                    <div class="p-6 space-y-5">

                        <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Akun (Login)</h3>

                        {{-- Nama Lengkap --}}
                        <div>
                            <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nama Lengkap <span class="text-red-500">*</span></label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Masukan nama lengkap siswa"
                                class="w-full bg-white dark:bg-slate-800 border @error('name') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('name')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div>
                            <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Email Siswa <span class="text-red-500">*</span></label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Contoh: siswa@sekolah.sch.id"
                                class="w-full bg-white dark:bg-slate-800 border @error('email') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('email')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label for="phone" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nomor Telepon / WhatsApp <span class="text-red-500">*</span></label>
                        <div class="relative w-full">
                            <input type="tel" id="iti-phone-input" placeholder="8123456789" required
                                class="w-full bg-white dark:bg-slate-800 border @error('phone') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono"
                                style="padding-left: 85px !important;">
                            <input type="hidden" name="phone" id="iti-hidden-phone" value="{{ old('phone') }}" required>
                        </div>
                        <script>
                            setTimeout(function() {
                                var input = document.getElementById("iti-phone-input");
                                var hidden = document.getElementById("iti-hidden-phone");
                                if (window.intlTelInput && input) {
                                    var iti = window.intlTelInput(input, {
                                        initialCountry: "id",
                                        separateDialCode: true,
                                        utilsScript: "https://cdn.jsdelivr.net/npm/intl-tel-input@17.0.19/build/js/utils.js"
                                    });
                                    if(hidden.value) iti.setNumber('+' + hidden.value);
                                    var updateHidden = function() {
                                        var raw = iti.getNumber();
                                        hidden.value = raw.replace(/\D/g, ''); 
                                    };
                                    // Event listener for 'input'.
                                    input.addEventListener('input', updateHidden);
                                    // Event listener for 'countrychange'.
                                    input.addEventListener('countrychange', updateHidden);
                                }
                            }, 500);
                        </script>
                            @error('phone')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Password --}}
                        <div>
                            <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Password <span class="text-red-500">*</span></label>
                            <div class="relative w-full" x-data="{ showPassword: false }">
                                <input :type="showPassword ? 'text' : 'password'" name="password" id="password" placeholder="Masukan password (min 8 max 12 karakter)"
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

                        <hr class="border-slate-100 dark:border-slate-800 my-6">
                        <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Profil Akademik & Pribadi</h3>

                        {{-- Kelas --}}
                        <div>
                            <label for="classroom_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Kelas</label>
                            <select name="classroom_id" id="classroom_id"
                                class="w-full bg-white dark:bg-slate-800 border @error('classroom_id') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                <option value="">Pilih Kelas</option>
                                @foreach($classrooms as $room)
                                    <option value="{{ $room->id }}" {{ old('classroom_id') == $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
                                @endforeach
                            </select>
                            @error('classroom_id')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- NIK & No KK (Terenkripsi AES-256) --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nik" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2 flex items-center justify-between">
                                    <span>NIK Siswa</span>
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-mono font-bold flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd"/></svg>
                                        AES-256
                                    </span>
                                </label>
                                <input type="text" name="nik" id="nik" value="{{ old('nik') }}" maxlength="16" placeholder="16 Digit NIK Siswa"
                                    class="w-full bg-white dark:bg-slate-800 border @error('nik') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono">
                                @error('nik')
                                    <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="no_kk" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2 flex items-center justify-between">
                                    <span>Nomor Kartu Keluarga (KK)</span>
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-mono font-bold flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd"/></svg>
                                        AES-256
                                    </span>
                                </label>
                                <input type="text" name="no_kk" id="no_kk" value="{{ old('no_kk') }}" maxlength="16" placeholder="16 Digit No. KK"
                                    class="w-full bg-white dark:bg-slate-800 border @error('no_kk') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono">
                                @error('no_kk')
                                    <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- NIS & NISN --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="nis" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">NIS</label>
                                <input type="text" name="nis" id="nis" value="{{ old('nis') }}" placeholder="Nomor Induk Siswa"
                                    class="w-full bg-white dark:bg-slate-800 border @error('nis') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono">
                                @error('nis')
                                    <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="nisn" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">NISN</label>
                                <input type="text" name="nisn" id="nisn" value="{{ old('nisn') }}" placeholder="Nomor Induk Siswa Nasional"
                                    class="w-full bg-white dark:bg-slate-800 border @error('nisn') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono">
                                @error('nisn')
                                    <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Gender --}}
                        <div>
                            <label for="gender" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Jenis Kelamin <span class="text-red-500">*</span></label>
                            <select name="gender" id="gender"
                                class="w-full bg-white dark:bg-slate-800 border @error('gender') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                            @error('gender')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Birth Place & Date --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="birth_place" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Tempat Lahir</label>
                                <input type="text" name="birth_place" id="birth_place" value="{{ old('birth_place') }}" placeholder="Contoh: Jakarta"
                                    class="w-full bg-white dark:bg-slate-800 border @error('birth_place') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                @error('birth_place')
                                    <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="birth_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Tanggal Lahir</label>
                                <input type="date" name="birth_date" id="birth_date" value="{{ old('birth_date') }}"
                                    class="w-full bg-white dark:bg-slate-800 border @error('birth_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                @error('birth_date')
                                    <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Status --}}
                        <div>
                            <label for="status" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Status Siswa <span class="text-red-500">*</span></label>
                            <select name="status" id="status"
                                class="w-full bg-white dark:bg-slate-800 border @error('status') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>Aktif</option>
                                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                                <option value="graduated" {{ old('status') == 'graduated' ? 'selected' : '' }}>Lulus</option>
                                <option value="transferred" {{ old('status') == 'transferred' ? 'selected' : '' }}>Mutasi</option>
                            </select>
                            @error('status')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    {{-- Action Buttons --}}
                    <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                        <a href="{{ route('students.index') }}"
                            class="px-4 py-2 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 active:scale-95 transition-all">
                            Batal
                        </a>
                        <button type="submit"
                            class="px-5 py-2 text-white text-xs sm:text-sm font-semibold rounded-xl transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>

            {{-- TAB 2: FORM IMPORT EXCEL MASSAL --}}
            <div x-show="tab === 'import'">
                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data">
                    {{-- CSRF token: protects this form against cross-site request forgery. --}}
                    @csrf
                    <div class="p-6 space-y-5">
                        
                        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                            <h4 class="text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider mb-1">Panduan Import Excel Massal</h4>
                            <p class="text-xs text-emerald-700 dark:text-emerald-400 leading-relaxed">
                                Silakan unduh template spreadsheet terlebih dahulu, isi data siswa sesuai dengan kolom header (nama_lengkap, email, nis, nisn, kelas, jenis_kelamin, tempat_lahir, tanggal_lahir, nik, no_kk), lalu unggah filenya di bawah ini.
                            </p>
                            <div class="mt-3 flex items-center gap-2">
                                <a href="{{ route('students.template') }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                    <span>Download Template Excel (.xlsx)</span>
                                </a>
                                <a href="{{ route('students.template', ['format' => 'csv']) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition">
                                    <span>Format CSV</span>
                                </a>
                            </div>
                        </div>

                        <div>
                            <label for="excel_file" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Pilih File Excel / CSV</label>
                            <input type="file" name="file" id="excel_file" required accept=".xlsx, .xls, .csv"
                                class="w-full text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 dark:file:bg-emerald-950/40 dark:file:text-emerald-400 hover:file:bg-emerald-100 transition border border-slate-200 dark:border-slate-700 rounded-xl p-1">
                            @error('file')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    {{-- Action Buttons Import --}}
                    <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                        <a href="{{ route('students.index') }}"
                            class="px-4 py-2 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 transition-all">
                            Batal
                        </a>
                        <button type="submit"
                            class="px-5 py-2 text-white text-xs sm:text-sm font-bold bg-emerald-600 hover:bg-emerald-700 rounded-xl transition-all shadow-md hover:shadow-lg active:scale-95">
                            Upload & Import Data
                        </button>
                    </div>
                </form>
            </div>

        </div>

    </div>

@endsection