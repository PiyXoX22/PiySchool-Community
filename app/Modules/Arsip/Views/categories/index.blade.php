{{-- 
    View: app\Modules\Arsip\Views\categories\index.blade.php
    Purpose: Listing page for categories in the Arsip module (table, search, pagination and row actions).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Arsip/Controllers.
--}}
@extends('layouts.app')
@section('title', 'Kategori Arsip - Modul Arsip')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    {{-- Container Utama --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Header Atas (Judul Utama & Breadcrumb) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Kategori Arsip</h1>
            </div>

            {{-- Breadcrumb --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Kategori Arsip
                </span>
            </div>
        </div>

        {{-- Card Container --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300 animate-fade-in">

            {{-- Card Header --}}
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    {{-- Ikon Box --}}
                    <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                        :class="accentClasses[accentColor].activeBg">
                        <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Klasifikasi Kategori Dokumen Arsip
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Pengelompokan folder berkas seperti SK Kepala Sekolah, Kurikulum, Izin Operasional, dan Kepegawaian.
                        </p>
                    </div>
                </div>

                {{-- Action Button --}}
                <div class="flex items-center gap-2.5">
                    @if(in_array(session('role'), ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Petugas Arsip', 'Admin', 'Owner', 'Yayasan']))
                        <a href="{{ route('arsip.categories.create') }}"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                            </svg>
                            <span>Tambah Kategori</span>
                        </a>
                    @endif

                    {{-- Cetak PDF --}}
                    <a href="{{ route('export.pdf.universal', ['model' => 'ArchiveCategory']) }}" data-queue-export="true" data-export-title="Rekapitulasi Kategori Arsip (PDF)"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Cetak PDF</span>
                    </a>
                </div>
            </div>

            {{-- Tabel Data --}}
            <div class="overflow-x-auto">
                {{-- Data table: one row is rendered for each record. --}}
                <table class="w-full text-left border-collapse">
                    {{-- Table header: column titles. --}}
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Nama Kategori</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Deskripsi / Peruntukan</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Jumlah Dokumen</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">Action</th>
                        </tr>
                    </thead>
                    {{-- Table body: rows are generated from the collection passed by the controller. --}}
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                        @forelse($categories as $cat)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-3.5 font-bold text-slate-800 dark:text-slate-200 text-xs sm:text-sm">
                                    {{ $cat->name }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-500 dark:text-slate-400">
                                    {{ $cat->description ?: '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ $cat->documents_count ?? $cat->documents()->count() }} berkas
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-center gap-3.5 sm:gap-3">
                                        <a href="{{ route('arsip.categories.edit', $cat->id) }}"
                                            class="group p-1 text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                                            title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2" stroke="currentColor"
                                                class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                            </svg>
                                        </a>
                                        {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                                        <form action="{{ route('arsip.categories.destroy', $cat->id) }}" method="POST"
                                            class="inline">
                                            {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                            @csrf @method('DELETE')
                                            <button type="submit"
                                                onclick="return confirm('Hapus kategori ini? Dokumen terkait akan terhapus.')"
                                                class="group p-1 text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                                title="Hapus">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2" stroke="currentColor"
                                                    class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        {{-- Empty state: shown when there are no records to display. --}}
                        @empty
                            <tr><td colspan="4" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">Belum ada kategori arsip digital.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>


    {{-- Pagination (Wajib Ada) --}}
    @if(isset($categories) && method_exists($categories, 'hasPages') && $categories->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 rounded-2xl mt-4">
            {{-- Pagination links (keep the current search/sort query string). --}}
            {{ $categories->links() }}
        </div>
    @endif

@endsection
