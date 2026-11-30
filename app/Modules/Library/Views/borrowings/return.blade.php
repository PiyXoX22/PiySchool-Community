{{-- 
    View: app\Modules\Library\Views\borrowings\return.blade.php
    Purpose: Return form for a borrowed book in the Library module (shows the loan, calculates any late fine, and confirms the return).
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
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Pengembalian Buku</h1>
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
                <span class="font-semibold text-slate-800 dark:text-slate-200">Pengembalian</span>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form action="{{ route('library.borrowings.return', $borrow->id) }}" method="POST">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf

                <div class="p-6 space-y-5">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Konfirmasi Pengembalian Buku</h3>

                    {{-- Ringkasan Pinjaman --}}
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Judul Buku</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $borrow->book->title ?? 'Buku Tidak Diketahui' }}</span>
                            <span class="text-[11px] text-slate-500 block mt-0.5 font-mono">ISBN: {{ $borrow->book->isbn ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Nama Peminjam</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">{{ $borrow->member->name ?? 'Anggota / Siswa' }}</span>
                            <span class="text-[11px] text-slate-500 block mt-0.5">Role: {{ $borrow->member->roles->first()->name ?? 'Member' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Tanggal Dipinjam</span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ \Carbon\Carbon::parse($borrow->borrow_date)->translatedFormat('l, d F Y') }}
                            </span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase font-bold block">Batas Jatuh Tempo</span>
                            <span class="text-xs font-semibold {{ \Carbon\Carbon::parse($borrow->due_date)->isPast() ? 'text-red-600 dark:text-red-400 font-bold' : 'text-slate-700 dark:text-slate-300' }}">
                                {{ \Carbon\Carbon::parse($borrow->due_date)->translatedFormat('l, d F Y') }}
                                @if(\Carbon\Carbon::parse($borrow->due_date)->isPast())
                                    (Terlambat {{ abs(now()->diffInDays(\Carbon\Carbon::parse($borrow->due_date), false)) }} hari)
                                @endif
                            </span>
                        </div>
                    </div>

                    {{-- Tanggal Pengembalian Fisik --}}
                    <div>
                        <label for="return_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Tanggal Pengembalian Fisik <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="return_date" id="return_date" value="{{ old('return_date', date('Y-m-d')) }}" required
                            class="w-full bg-white dark:bg-slate-800 border @error('return_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        <p class="text-[11px] text-slate-400 mt-1.5">Denda keterlambatan (Rp 1.000 / hari) dihitung otomatis jika tanggal pengembalian melewati batas jatuh tempo.</p>
                        @error('return_date')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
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
                        Selesaikan Pengembalian
                    </button>
                </div>
            </form>
        </div>

    </div>
@endsection
