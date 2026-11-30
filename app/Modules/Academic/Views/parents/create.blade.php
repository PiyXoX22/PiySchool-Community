{{-- 
    View: app\Modules\Academic\Views\parents\create.blade.php
    Purpose: Form page to create a new record of parents in the Academic module (validation errors appear under each field).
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

    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Header & Breadcrumb --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Tambah Wali Murid / Orang Tua</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2005/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('users.index-parent') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Orang Tua</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Tambah</span>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form method="POST" action="{{ route('users.index-parent.store') }}">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                <div class="p-6 space-y-5">

                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Akun (Login)</h3>

                    {{-- Nama Lengkap --}}
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nama Lengkap Wali <span class="text-red-500">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Masukan nama lengkap wali murid"
                            class="w-full bg-white dark:bg-slate-800 border @error('name') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" required>
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Email <span class="text-red-500">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="Contoh: wali.murid@email.com"
                            class="w-full bg-white dark:bg-slate-800 border @error('email') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all" required>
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
                                class="w-full bg-white dark:bg-slate-800 border @error('password') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 pr-10 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono" required>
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

                    {{-- Password Confirmation --}}
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Konfirmasi Password <span class="text-red-500">*</span></label>
                        <div class="relative w-full" x-data="{ showConfirm: false }">
                            <input :type="showConfirm ? 'text' : 'password'" name="password_confirmation" id="password_confirmation" placeholder="Ulangi password"
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 pr-10 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono" required>
                            <button type="button" @click="showConfirm = !showConfirm"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 transition-colors focus:outline-none"
                                tabindex="-1" aria-label="Toggle password confirmation visibility">
                                <svg x-show="!showConfirm" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showConfirm" x-cloak class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Hubungkan Siswa (Cascading: Kelas Terlebih Dahulu Baru Anak) --}}
                    @php
                        $studentsJson = $students->map(function($s) {
                            return [
                                'id' => (string) $s->id,
                                'name' => $s->user?->name ?? 'Tanpa Nama',
                                'nisn' => $s->nisn ?? '-',
                                'classroom_id' => (string) ($s->classroom_id ?? ''),
                                'classroom_name' => $s->classroom?->name ?? 'Tanpa Kelas',
                            ];
                        })->values();
                        $initialSelected = array_map('strval', old('student_ids', []));
                    @endphp

                    <div x-data="{
                        selectedClass: '',
                        tempStudent: '',
                        selectedIds: {{ json_encode($initialSelected) }},
                        allStudents: {{ json_encode($studentsJson) }},
                        get filteredStudents() {
                            if (!this.selectedClass) return [];
                            if (this.selectedClass === 'all') return this.allStudents;
                            if (this.selectedClass === 'none') return this.allStudents.filter(s => !s.classroom_id);
                            return this.allStudents.filter(s => s.classroom_id === this.selectedClass);
                        },
                        get selectedStudentsData() {
                            return this.allStudents.filter(s => this.selectedIds.includes(s.id));
                        },
                        addStudent(id) {
                            if (id && !this.selectedIds.includes(id)) {
                                this.selectedIds.push(id);
                            }
                        },
                        removeStudent(id) {
                            this.selectedIds = this.selectedIds.filter(item => item !== id);
                        }
                    }" class="space-y-3 p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div>
                            <label class="block text-sm font-bold text-slate-800 dark:text-slate-200 mb-1">
                                Hubungkan Siswa / Anak
                            </label>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">
                                Pilih kelas terlebih dahulu untuk mempersempit daftar siswa agar pencarian lebih cepat dan tidak membingungkan.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            {{-- 1. Dropdown Kelas --}}
                            <div>
                                <label for="class_filter" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                    1. Pilih Kelas Terlebih Dahulu <span class="text-red-500">*</span>
                                </label>
                                <select id="class_filter" x-model="selectedClass"
                                    class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-xl py-2 px-3 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                                    <option value="">-- Pilih Kelas Siswa --</option>
                                    @foreach($classrooms as $cls)
                                        <option value="{{ (string)$cls->id }}">{{ $cls->name }}</option>
                                    @endforeach
                                    <option value="none">Siswa Belum Ada Kelas</option>
                                    <option value="all">Tampilkan Semua Kelas</option>
                                </select>
                            </div>

                            {{-- 2. Dropdown Siswa --}}
                            <div>
                                <label for="student_picker" class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                    2. Pilih Nama Siswa / Anak
                                </label>
                                <select id="student_picker" x-model="tempStudent"
                                    :disabled="!selectedClass"
                                    @change="if(tempStudent) { addStudent(tempStudent); tempStudent = ''; }"
                                    class="w-full bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-600 rounded-xl py-2 px-3 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all disabled:opacity-50 disabled:bg-slate-100 dark:disabled:bg-slate-800">
                                    <option value="" x-text="!selectedClass ? '-- Pilih Kelas Dahulu Di Samping --' : (filteredStudents.length === 0 ? '-- Tidak Ada Siswa di Kelas Ini --' : '-- Klik untuk Memilih Siswa --')"></option>
                                    <template x-for="st in filteredStudents" :key="st.id">
                                        <option :value="st.id" :disabled="selectedIds.includes(st.id)"
                                            x-text="st.name + ' (NISN: ' + st.nisn + ')' + (selectedIds.includes(st.id) ? ' [Sudah Dipilih]' : '')">
                                        </option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        {{-- Hidden inputs to submit array of student_ids --}}
                        <template x-for="id in selectedIds" :key="id">
                            <input type="hidden" name="student_ids[]" :value="id">
                        </template>

                        {{-- Daftar Anak Terhubung (Badges) --}}
                        <div class="mt-3 pt-3 border-t border-slate-200 dark:border-slate-700">
                            <div class="text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 flex items-center justify-between">
                                <span>Daftar Anak Terpilih:</span>
                                <span class="text-[11px] font-bold text-blue-600 dark:text-blue-400" x-text="selectedIds.length + ' Siswa'"></span>
                            </div>

                            <div x-show="selectedIds.length === 0" class="text-xs text-slate-400 italic py-2 text-center bg-white dark:bg-slate-900/40 rounded-xl border border-dashed border-slate-200 dark:border-slate-700">
                                Belum ada siswa yang ditambahkan ke akun wali murid ini.
                            </div>

                            <div x-show="selectedIds.length > 0" class="flex flex-wrap gap-2">
                                <template x-for="s in selectedStudentsData" :key="s.id">
                                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-sm text-xs">
                                        <span class="w-6 h-6 rounded-full bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 flex items-center justify-center font-bold text-[10px]" x-text="s.name.substring(0, 2).toUpperCase()"></span>
                                        <div>
                                            <span class="font-bold text-slate-800 dark:text-slate-200" x-text="s.name"></span>
                                            <span class="text-[10px] text-slate-400 ml-1" x-text="'(' + s.classroom_name + ' | NISN: ' + s.nisn + ')'"></span>
                                        </div>
                                        <button type="button" @click="removeStudent(s.id)" class="text-slate-400 hover:text-red-500 p-0.5 rounded transition-colors ml-1" title="Hapus dari daftar">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        @error('student_ids')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Action Buttons --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('users.index-parent') }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-95 transition-all">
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
