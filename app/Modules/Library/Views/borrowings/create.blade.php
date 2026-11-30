{{-- 
    View: app\Modules\Library\Views\borrowings\create.blade.php
    Purpose: Form page to create a new record of borrowings in the Library module (validation errors appear under each field).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Library/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')
    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Header & Breadcrumb --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Catat Peminjaman Buku</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('library.borrowings.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Peminjaman Buku</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Catat</span>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form action="{{ route('library.borrowings.store') }}" method="POST">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf

                <div class="p-6 space-y-5">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Peminjaman</h3>

                    <div>
                        <label for="book_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Pilih Judul Buku (Stok Tersedia) <span class="text-red-500">*</span>
                        </label>
                        <select name="book_id" id="book_id" required
                            class="w-full bg-white dark:bg-slate-800 border @error('book_id') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            <option value="">-- Pilih Buku yang Tersedia --</option>
                            @foreach($availableBooks as $ab)
                                <option value="{{ $ab->id }}" @selected(old('book_id') == $ab->id)>
                                    {{ $ab->title }} (Sisa Stok: {{ $ab->available_copies }} eks | Rak: {{ $ab->location_rack ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                        @error('book_id')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="member_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Pilih Anggota / Siswa Peminjam <span class="text-red-500">*</span>
                        </label>
                        <select name="member_id" id="member_id" required
                            class="w-full bg-white dark:bg-slate-800 border @error('member_id') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            <option value="">-- Pilih Anggota / Siswa --</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" @selected(old('member_id') == $m->id)>
                                    {{ $m->name }} ({{ $m->phone ? 'No. WA: ' . $m->phone : $m->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('member_id')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="borrow_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Tanggal Pinjam <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="borrow_date" id="borrow_date" value="{{ old('borrow_date', date('Y-m-d')) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('borrow_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('borrow_date')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="due_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Tanggal Jatuh Tempo <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="due_date" id="due_date" value="{{ old('due_date', date('Y-m-d', strtotime('+7 days'))) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('due_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('due_date')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-100 dark:border-blue-900/50 text-xs text-blue-700 dark:text-blue-300">
                        <span class="font-bold">Notifikasi Otomatis:</span> Sistem akan otomatis menghitung masa pinjam dan dapat mengirimkan pengingat jika melewati batas jatuh tempo.
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('library.borrowings.index') }}"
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
