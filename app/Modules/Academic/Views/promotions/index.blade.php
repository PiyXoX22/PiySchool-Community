{{-- 
    View: app\Modules\Academic\Views\promotions\index.blade.php
    Purpose: Listing page for promotions in the Academic module (table, search, pagination and row actions).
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
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Kenaikan Kelas &amp; Kelulusan</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}"
                    class="hover:text-primary transition-colors">Dashboard</a>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Kenaikan Kelas</span>
            </div>
        </div>

        @if(!$activeYear)
            <div class="bg-red-50 dark:bg-red-900/30 border-l-4 border-red-500 p-4 mb-6 rounded-r-2xl">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700 dark:text-red-300">
                            <strong>AKSES TERKUNCI:</strong> Kepala Sekolah telah menonaktifkan atau belum mendirikan 'Tahun
                            Ajaran Aktif'. Mesin perumusan nilai dan vonis kenaikan kelas dibekukan secara global mutlak menurut
                            SOP Pemerintahan.
                        </p>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-emerald-50 dark:bg-emerald-900/30 border-l-4 border-emerald-500 p-4 mb-6 rounded-r-2xl">
                <div class="flex items-center">
                    <div class="ml-3">
                        <p class="text-sm text-emerald-700 dark:text-emerald-300">
                            <strong>TAHUN AJARAN {{ $activeYear->name }} DIBUKA:</strong> Anda diizinkan mendeklarasikan
                            (Bulk-Update) kelulusan dan kenaikan para anak didik. <br>
                            <u>PERINGATAN SISTEM:</u> Jika Kepala Sekolah kelak menekan tombol "Tutup Tahun Ajaran", semua anak
                            yang berstatus "Lulus" otomatis ditendang dari sistem aktif sebagai Alumni.
                        </p>
                    </div>
                </div>
            </div>
        @endif


        {{-- Form & DataGrid Card --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in w-full">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form action="{{ route('promotions.store') }}" method="POST">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                <div class="overflow-x-auto">
                    {{-- Data table: one row is rendered for each record. --}}
                    <table class="w-full text-left border-collapse">
                        {{-- Table header: column titles. --}}
                        <thead>
                            <tr
                                class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400 tracking-wide uppercase">
                                <th class="px-6 py-4">NIS</th>
                                <th class="px-6 py-4">Nama Siswa / Detail</th>
                                <th class="px-6 py-4">Ruang Kelas</th>
                                <th class="px-6 py-4">Status Validasi Saat Ini</th>
                                <th class="px-6 py-4">Aksi Kelulusan / Kenaikan</th>
                            </tr>
                        </thead>
                        {{-- Table body: rows are generated from the collection passed by the controller. --}}
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                            @forelse($students as $student)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-sm text-slate-900 dark:text-slate-100 font-bold font-mono">
                                        {{ $student->nis }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-slate-800 dark:text-slate-300">
                                            {{ optional($student->user)->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-500 mt-0.5">
                                            {{ $student->gender == 'L' ? 'Laki-Laki' : 'Perempuan' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span
                                            class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-lg bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800/50">
                                            {{ optional($student->classroom)->name ?? 'Tanpa Kelas' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400">
                                        {{ $student->promotion_status }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <select name="promotions[{{ $student->id }}]" {{ !$activeYear ? 'disabled' : '' }}
                                            class="mt-1 block py-2.5 px-3 w-48 bg-white dark:bg-slate-800 border @if(!$activeYear) border-slate-100 dark:border-slate-700 opacity-50 cursor-not-allowed @else border-slate-200 dark:border-slate-700 @endif rounded-xl text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                            <option value="Belum Ditentukan" {{ $student->promotion_status == 'Belum Ditentukan' ? 'selected' : '' }}>-- Tunda Keputusan --</option>
                                            <option value="Naik Kelas" {{ $student->promotion_status == 'Naik Kelas' ? 'selected' : '' }}>Naik Kelas</option>
                                            <option value="Tinggal Kelas" {{ $student->promotion_status == 'Tinggal Kelas' ? 'selected' : '' }}>Tinggal Kelas</option>
                                            <option value="Lulus" {{ $student->promotion_status == 'Lulus' ? 'selected' : '' }}>LULUS (Alumni)</option>
                                        </select>
                                    </td>
                                </tr>
                            {{-- Empty state: shown when there are no records to display. --}}
                            @empty
                                <tr>
                                    <td colspan="5"
                                        class="px-6 py-8 text-center text-sm font-medium text-slate-500 dark:text-slate-400">
                                        Belum ada peserta didik terdaftar pada unit instansi sekolah Anda.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

            @if(isset($students) && method_exists($students, 'hasPages') && $students->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                    {{-- Pagination links (keep the current search/sort query string). --}}
                    {{ $students->links() }}
                </div>
            @endif

                </div>

                {{-- Action Buttons (Matching ERP Generic Form layout) --}}
                <div
                    class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3 align-middle items-center">
                    <button type="submit" {{ !$activeYear ? 'disabled' : '' }}
                        class="px-5 py-2.5 text-white text-xs sm:text-sm font-semibold rounded-xl transition-all duration-200 shadow-md {{ !$activeYear ? 'bg-slate-400 dark:bg-slate-700 cursor-not-allowed' : 'hover:shadow-lg hover:-translate-y-0.5 active:scale-95' }}"
                        :class="{{ !$activeYear ? "''" : 'accentClasses[accentColor].bg' }}">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4">
                                </path>
                            </svg>
                            <span>Simpan Formulir Massal (Bulk Save)</span>
                        </div>
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection