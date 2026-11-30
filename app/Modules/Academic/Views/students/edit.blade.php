{{-- 
    View: app\Modules\Academic\Views\students\edit.blade.php
    Purpose: Form page to edit an existing record of students in the Academic module (fields are pre-filled from the model).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Header & Breadcrumb --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Siswa</h1>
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
                <span class="font-semibold text-slate-800 dark:text-slate-200">Edit</span>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form method="POST" action="{{ route('students.update', $student->id) }}">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                @method('PUT')
                <div class="p-6 space-y-5">

                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Akun (Login)</h3>

                    {{-- Nama Lengkap --}}
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nama Lengkap</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $student->user->name ?? '') }}" placeholder="Masukan nama lengkap siswa"
                            class="w-full bg-white dark:bg-slate-800 border @error('name') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Email Siswa</label>
                        <input type="email" name="email" id="email" value="{{ old('email', $student->user->email ?? '') }}" placeholder="Contoh: siswa@sekolah.sch.id"
                            class="w-full bg-white dark:bg-slate-800 border @error('email') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Password (Kosongkan jika tidak diubah)</label>
                        <div class="relative w-full" x-data="{ showPassword: false }">
                            <input :type="showPassword ? 'text' : 'password'" name="password" id="password" placeholder="Masukan password baru (minimal 6 karakter)"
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
                                <option value="{{ $room->id }}" {{ old('classroom_id', $student->classroom_id) == $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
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
                            <input type="text" name="nik" id="nik" value="{{ old('nik', $student->nik) }}" maxlength="16" placeholder="16 Digit NIK Siswa"
                                class="w-full bg-white dark:bg-slate-800 border @error('nik') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono font-mono">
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
                            <input type="text" name="no_kk" id="no_kk" value="{{ old('no_kk', $student->no_kk) }}" maxlength="16" placeholder="16 Digit No. KK"
                                class="w-full bg-white dark:bg-slate-800 border @error('no_kk') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono font-mono">
                            @error('no_kk')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- NIS & NISN --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nis" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">NIS</label>
                            <input type="text" name="nis" id="nis" value="{{ old('nis', $student->nis) }}" placeholder="Nomor Induk Siswa"
                                class="w-full bg-white dark:bg-slate-800 border @error('nis') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono font-mono">
                            @error('nis')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nisn" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">NISN</label>
                            <input type="text" name="nisn" id="nisn" value="{{ old('nisn', $student->nisn) }}" placeholder="Nomor Induk Siswa Nasional"
                                class="w-full bg-white dark:bg-slate-800 border @error('nisn') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono font-mono">
                            @error('nisn')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Gender --}}
                    <div>
                        <label for="gender" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Jenis Kelamin</label>
                        <select name="gender" id="gender"
                            class="w-full bg-white dark:bg-slate-800 border @error('gender') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            <option value="male" {{ old('gender', $student->gender) == 'male' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="female" {{ old('gender', $student->gender) == 'female' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                        @error('gender')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Birth Place & Date --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="birth_place" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Tempat Lahir</label>
                            <input type="text" name="birth_place" id="birth_place" value="{{ old('birth_place', $student->birth_place) }}" placeholder="Contoh: Jakarta"
                                class="w-full bg-white dark:bg-slate-800 border @error('birth_place') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('birth_place')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="birth_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Tanggal Lahir</label>
                            <input type="date" name="birth_date" id="birth_date" value="{{ old('birth_date', $student->birth_date) }}"
                                class="w-full bg-white dark:bg-slate-800 border @error('birth_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('birth_date')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Status --}}
                    <div>
                        <label for="status" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Status Siswa</label>
                        <select name="status" id="status"
                            class="w-full bg-white dark:bg-slate-800 border @error('status') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            <option value="active" {{ old('status', $student->status) == 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ old('status', $student->status) == 'inactive' ? 'selected' : '' }}>Tidak Aktif</option>
                            <option value="graduated" {{ old('status', $student->status) == 'graduated' ? 'selected' : '' }}>Lulus</option>
                            <option value="transferred" {{ old('status', $student->status) == 'transferred' ? 'selected' : '' }}>Mutasi</option>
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

    </div>

@endsection
