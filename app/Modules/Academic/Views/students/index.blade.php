{{-- 
    View: app\Modules\Academic\Views\students\index.blade.php
    Purpose: Listing page for students in the Academic module (table, search, pagination and row actions).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

        <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300" x-data="{ showImportModal: window.location.hash === '#import' }">

            {{-- Header Atas --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                <div class="flex items-center gap-3">
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Siswa</h1>
                </div>

                <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                    <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                        Dashboard
                    </a>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                        stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                    <span class="font-semibold text-slate-800 dark:text-slate-200">
                        Siswa
                    </span>
                </div>
            </div>

            @if(session('warning'))
                <div class="mb-5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 text-amber-800 dark:text-amber-300 px-4 py-3 text-xs font-medium flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                </div>
            @endif

            @if(session('credential_card'))
                @php $cred = session('credential_card'); @endphp
                <div class="mb-6 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                    <div class="text-xs text-emerald-900 dark:text-emerald-200 space-y-1">
                        <p class="font-extrabold text-sm flex items-center gap-2">
                            <x-heroicon-o-key class="w-4 h-4 text-emerald-600" />
                            Sandi Baru Akun Siswa Siap Dikirim ({{ $cred['name'] ?? '' }})
                        </p>
                        <p>
                            Email: <code class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 font-bold">{{ $cred['email'] ?? '-' }}</code>
                            &bull; Sandi Sementara: <code class="px-1.5 py-0.5 rounded bg-white dark:bg-slate-900 font-extrabold text-emerald-700 dark:text-emerald-300">{{ $cred['password'] ?? '-' }}</code>
                        </p>
                    </div>
                    @if(!empty($cred['wa_url']))
                        <a href="{{ $cred['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm shrink-0 transition">
                            <i class="fa-brands fa-whatsapp"></i>
                            Kirim ke WhatsApp
                        </a>
                    @endif
                </div>
            @endif



            {{-- Card Container --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

                {{-- Card Header --}}
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                            :class="accentClasses[accentColor].activeBg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" :class="accentClasses[accentColor].text"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                                Data Siswa
                            </h2>
                            <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                                Kelola data individu siswa beserta penempatan kelas mereka.
                            </p>
                        </div>
                    </div>

                    {{-- Action Button --}}
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="showImportModal = true"
                            class="flex items-center justify-center gap-2 px-3.5 h-10 rounded-xl text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-900/50 border border-emerald-200 dark:border-emerald-800 transition-all duration-200 shadow-sm hover:shadow active:scale-95">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Import Excel</span>
                        </button>

                        <a href="{{ route('students.create') }}"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                            </svg>
                            <span>Tambah</span>
                    </a>
                    
                    {{-- Cetak PDF --}}
                    <a href="{{ route('export.pdf.universal', ['model' => 'Student']) }}" data-queue-export="true" data-export-title="Rekapitulasi Data Siswa (PDF)"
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

                {{-- Search Panel --}}
                <div class="p-5 bg-slate-50/50 dark:bg-slate-800/10 border-b border-slate-100 dark:border-slate-800">
                    {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                    <form method="GET" action="{{ route('students.index') }}">
                        <div class="flex gap-3">
                            <div class="relative w-full max-w-xs">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 dark:text-slate-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                        stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.604 10.604Z" />
                                    </svg>
                                </span>
                                <input type="text" name="search" value="{{ request('search') }}"
                                    placeholder="Cari nama, email, NIS, NISN..."
                                    class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 pl-9 pr-4 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                            </div>
                            <button type="submit"
                                class="px-4 py-2 bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl transition">
                                Cari
                            </button>
                            @if(request('search'))
                                <a href="{{ route('students.index') }}"
                                    class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs font-semibold rounded-xl hover:bg-slate-50 transition">
                                    Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                {{-- Tabel Data --}}
                <div class="overflow-x-auto">
{{-- Data table: one row is rendered for each record. --}}
<table class="w-full text-left border-collapse">
                        {{-- Table header: column titles. --}}
                        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">
                                    No
                                </th>

                                {{-- NIS/NISN --}}
                                <th class="px-5 py-3.5 text-xs font-bold tracking-wider text-center">
                                    <a href="{{ route('students.index', array_merge(request()->except('page'), [
        'sort' => 'nis',
        'direction' => request('sort') == 'nis' && request('direction') == 'asc' ? 'desc' : 'asc'
    ])) }}" class="group inline-flex items-center justify-center gap-1.5 transition mx-auto"
                                        :class="accentColor && '{{ request('sort') }}' == 'nis' ? accentClasses[accentColor].text : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'">
                                        <span>NIS / NISN</span>
                                        @if(request('sort') == 'nis')
                                            @if(request('direction') == 'asc')
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                                </svg>
                                            @else
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            @endif
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 15 3.75 3.75L15.75 15m-7.5-6 3.75-3.75L15.75 9" />
                                            </svg>
                                        @endif
                                    </a>
                                </th>

                                <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                    Nama Siswa
                                </th>

                                <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                    Kelas
                                </th>

                                <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                    Gender
                                </th>

                                <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                    Status
                                </th>

                                <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">
                                    Action
                                </th>
                            </tr>
                        </thead>

                        {{-- Table body: rows are generated from the collection passed by the controller. --}}
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                            @forelse($students as $item)
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                    <td class="px-5 py-3.5 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                        {{ $students->firstItem() + $loop->index }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center text-xs text-slate-700 dark:text-slate-300 font-mono">
                                        {{ $item->nis ?? '-' }} / {{ $item->nisn ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $item->user->name ?? '-' }}
                                        </div>
                                        <div class="text-xxs text-slate-500 dark:text-slate-400">
                                            {{ $item->user->email ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex items-center bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-400 px-2.5 py-1 rounded-lg text-xs font-semibold">
                                            {{ $item->classroom->name ?? 'Belum Ada Kelas' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center text-xs text-slate-600 dark:text-slate-400">
                                        {{ $item->gender == 'male' ? 'Laki-laki' : 'Perempuan' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        @if($item->status === 'active')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-green-600 dark:bg-green-500"></span>
                                                Aktif
                                            </span>
                                        @elseif($item->status === 'inactive')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                Tidak Aktif
                                            </span>
                                        @elseif($item->status === 'graduated')
                                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-800 dark:bg-purple-950/30 dark:text-purple-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-purple-600"></span>
                                                Lulus
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800 dark:bg-yellow-950/30 dark:text-yellow-400">
                                                Mutasi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center justify-center gap-3.5 sm:gap-3">
                                            {{-- 1-Klik Reset Sandi + WA --}}
                                            @if($item->user_id && in_array(session('role'), ['Kepala Sekolah', 'Admin'], true))
                                                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                                                <form action="{{ route('kepsek.users.reset-password', $item->user_id) }}" method="POST" class="inline"
                                                    onsubmit="return confirm('Reset kata sandi akun siswa {{ addslashes($item->user->name ?? '') }} dan buat kartu kirim WhatsApp?')">
                                                    {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                    @csrf
                                                    <button type="submit"
                                                        class="group p-1 text-amber-500 hover:text-amber-700 dark:hover:text-amber-300 transition-colors"
                                                        title="1-Klik Reset Sandi & Kirim WA">
                                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif

                                            {{-- Edit --}}
                                            <a href="{{ route('students.edit', $item->id) }}"
                                                class="group p-1 text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                                                title="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2" stroke="currentColor"
                                                    class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                                </svg>
                                            </a>

                                            {{-- Delete --}}
                                            <form action="{{ route('students.destroy', $item->id) }}" method="POST"
                                                class="inline">
                                                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                @csrf
                                                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                                                @method('DELETE')
                                                <button type="submit"
                                                    onclick="return confirm('Yakin ingin menghapus data siswa ini?')"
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
                                <tr>
                                    <td colspan="7" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                                        Belum ada data siswa.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer Pagination --}}
            <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
                <div class="text-center sm:text-left">
                    Menampilkan
                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $students->firstItem() ?? 0 }}</span>
                    -
                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $students->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $students->total() ?? 0 }}</span>
                    data
                </div>
                <div class="w-full sm:w-auto flex justify-center sm:justify-end dark:text-slate-300">
                    {{-- Pagination links (keep the current search/sort query string). --}}
                    {{ $students->links() }}
                </div>
            </div>

        </div>


            {{-- Modal Import Excel Siswa --}}
            <div x-show="showImportModal" x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-all"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0">
                <div @click.away="showImportModal = false"
                    class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden transform transition-all"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:scale-95">
                    
                    {{-- Modal Header --}}
                    <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-100 dark:border-emerald-900/50">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Import Data Siswa</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Unggah file spreadsheet Excel (.xlsx, .xls) atau CSV</p>
                            </div>
                        </div>
                        <button type="button" @click="showImportModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    {{-- Modal Form --}}
                    <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data">
                        {{-- CSRF token: protects this form against cross-site request forgery. --}}
                        @csrf
                        <div class="p-6 space-y-4">
                            {{-- Download Template Banner --}}
                            <div class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-100 dark:border-emerald-900/40">
                                <div>
                                    <h4 class="text-xs font-bold text-emerald-900 dark:text-emerald-300">Belum punya format template?</h4>
                                    <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-0.5 leading-relaxed">
                                        Unduh template yang sudah terformat rapi sesuai kolom sistem (nama, nis, nisn, kelas, gender, tgl lahir).
                                    </p>
                                </div>
                                <div class="mt-3 flex items-center gap-2">
                                    <a href="{{ route('students.template') }}"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                        <span>Template Excel (.xlsx)</span>
                                    </a>
                                    <a href="{{ route('students.template', ['format' => 'csv']) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 text-xs font-semibold transition">
                                        <span>Format CSV</span>
                                    </a>
                                </div>
                            </div>

                            {{-- File Upload --}}
                            <div>
                                <label for="modal_excel_file" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                    Pilih File Excel / CSV
                                </label>
                                <input type="file" name="file" id="modal_excel_file" required accept=".xlsx, .xls, .csv"
                                    class="w-full text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 dark:file:bg-emerald-950/40 dark:file:text-emerald-300 hover:file:bg-emerald-100 transition border border-slate-200 dark:border-slate-700 rounded-2xl p-1.5 bg-slate-50/50 dark:bg-slate-800/40">
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1.5">Maksimal ukuran file 5 MB (.xlsx, .xls, .csv).</p>
                            </div>

                            {{-- Catatan Panduan --}}
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 p-3 text-[11px] text-slate-500 dark:text-slate-400 space-y-1">
                                <p class="font-semibold text-slate-700 dark:text-slate-300 flex items-center gap-1.5"><x-heroicon-o-light-bulb class="w-4 h-4 text-amber-500 shrink-0" /> Informasi & Ketentuan:</p>
                                <p>• Siswa dengan NIS atau Email yang sudah ada akan otomatis diperbarui profilnya.</p>
                                <p>• Nama kelas akan dicocokkan otomatis dengan data kelas yang ada di sekolah.</p>
                                <p>• Seluruh data yang diimpor akan langsung terikat ke sekolah Anda dan kuota paket aktif.</p>
                            </div>
                        </div>

                        {{-- Modal Footer --}}
                        <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-2.5">
                            <button type="button" @click="showImportModal = false"
                                class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs font-semibold rounded-xl hover:bg-slate-100 transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2 text-white text-xs font-bold bg-emerald-600 hover:bg-emerald-700 rounded-xl transition shadow-md hover:shadow-lg active:scale-95 flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                <span>Unggah &amp; Import Data</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

@endsection