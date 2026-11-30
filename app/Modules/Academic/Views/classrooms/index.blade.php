{{-- 
    View: app\Modules\Academic\Views\classrooms\index.blade.php
    Purpose: Listing page for classrooms in the Academic module (table, search, pagination and row actions).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Header Atas (Judul Utama & Breadcrumb) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Kelas</h1>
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
                    Kelas
                </span>
            </div>
        </div>


        {{-- Card Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Card Header --}}
            <div
                class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                        :class="accentClasses[accentColor].activeBg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" :class="accentClasses[accentColor].text"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Data Kelas
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Kelola data kelas pembelajaran dan hubungannya dengan jurusan serta tingkat tingkatan kelas.
                        </p>
                    </div>
                </div>

                {{-- Action Button --}}
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('classrooms.create') }}"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                        </svg>
                        <span>Tambah</span>
                    </a>
                    
                    {{-- Cetak PDF --}}
                    <a href="{{ route('export.pdf.universal', ['model' => 'Classroom']) }}" data-queue-export="true" data-export-title="Rekapitulasi Rombel & Kelas (PDF)"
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
                <form method="GET" action="{{ route('classrooms.index') }}">
                    <div class="flex gap-3">
                        <div class="relative w-full max-w-xs">
                            <span
                                class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 dark:text-slate-500">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.604 10.604Z" />
                                </svg>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="Cari nama kelas, tingkat, atau jurusan"
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 pl-9 pr-4 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                        </div>
                        <button type="submit"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl transition">
                            Cari
                        </button>
                        @if(request('search'))
                            <a href="{{ route('classrooms.index') }}"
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
                            <th
                                class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">
                                No
                            </th>

                            {{-- Sorting Nama Kelas --}}
                            <th class="px-5 py-3.5 text-xs font-bold tracking-wider text-center">
                                <a href="{{ route('classrooms.index', array_merge(request()->except('page'), [
        'sort' => 'name',
        'direction' => request('sort') == 'name' && request('direction') == 'asc' ? 'desc' : 'asc'
    ])) }}"
                                    class="group inline-flex items-center justify-center gap-1.5 transition mx-auto"
                                    :class="accentColor && '{{ request('sort') }}' == 'name' ? accentClasses[accentColor].text : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'">
                                    <span>Nama Kelas</span>
                                    @if(request('sort') == 'name')
                                        @if(request('direction') == 'asc')
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        @endif
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor"
                                            class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m8.25 15 3.75 3.75L15.75 15m-7.5-6 3.75-3.75L15.75 9" />
                                        </svg>
                                    @endif
                                </a>
                            </th>

                            {{-- Sorting Tingkat Kelas --}}
                            <th class="px-5 py-3.5 text-xs font-bold tracking-wider text-center">
                                <a href="{{ route('classrooms.index', array_merge(request()->except('page'), [
        'sort' => 'grade_level_id',
        'direction' => request('sort') == 'grade_level_id' && request('direction') == 'asc' ? 'desc' : 'asc'
    ])) }}"
                                    class="group inline-flex items-center justify-center gap-1.5 transition mx-auto"
                                    :class="accentColor && '{{ request('sort') }}' == 'grade_level_id' ? accentClasses[accentColor].text : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'">
                                    <span>Tingkat Kelas</span>
                                    @if(request('sort') == 'grade_level_id')
                                        @if(request('direction') == 'asc')
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        @endif
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor"
                                            class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m8.25 15 3.75 3.75L15.75 15m-7.5-6 3.75-3.75L15.75 9" />
                                        </svg>
                                    @endif
                                </a>
                            </th>

                            {{-- Sorting Jurusan --}}
                            <th class="px-5 py-3.5 text-xs font-bold tracking-wider text-center">
                                <a href="{{ route('classrooms.index', array_merge(request()->except('page'), [
        'sort' => 'department_id',
        'direction' => request('sort') == 'department_id' && request('direction') == 'asc' ? 'desc' : 'asc'
    ])) }}"
                                    class="group inline-flex items-center justify-center gap-1.5 transition mx-auto"
                                    :class="accentColor && '{{ request('sort') }}' == 'department_id' ? accentClasses[accentColor].text : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'">
                                    <span>Jurusan</span>
                                    @if(request('sort') == 'department_id')
                                        @if(request('direction') == 'asc')
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        @endif
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                            stroke="currentColor"
                                            class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m8.25 15 3.75 3.75L15.75 15m-7.5-6 3.75-3.75L15.75 9" />
                                        </svg>
                                    @endif
                                </a>
                            </th>

                            <th
                                class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">
                                Action
                            </th>
                        </tr>
                    </thead>

                    {{-- Table body: rows are generated from the collection passed by the controller. --}}
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                        @forelse($classrooms as $item)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-3.5 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                    {{ $classrooms->firstItem() + $loop->index }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $item->name }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                                        {{ $item->gradeLevel?->name ?? '-' }} ({{ $item->gradeLevel?->level ?? '-' }})
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span
                                        class="inline-flex items-center bg-blue-50 dark:bg-blue-950/30 text-blue-700 dark:text-blue-400 px-2.5 py-1 rounded-lg text-xs font-bold">
                                        {{ $item->department?->name ?? '-' }} ({{ $item->department?->code ?? '-' }})
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-center gap-3.5 sm:gap-3">
                                        {{-- Edit --}}
                                        <a href="{{ route('classrooms.edit', $item->id) }}"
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
                                        <form action="{{ route('classrooms.destroy', $item->id) }}" method="POST"
                                            class="inline">
                                            {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                            @csrf
                                            {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                                            @method('DELETE')
                                            <button type="submit"
                                                onclick="return confirm('Yakin ingin menghapus data kelas ini?')"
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
                                <td colspan="5" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                                    Belum ada data kelas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer Pagination --}}
        <div
            class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
            <div class="text-center sm:text-left">
                Menampilkan
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $classrooms->firstItem() ?? 0 }}</span>
                -
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $classrooms->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $classrooms->total() ?? 0 }}</span>
                data
            </div>
            <div class="w-full sm:w-auto flex justify-center sm:justify-end dark:text-slate-300">
                {{-- Pagination links (keep the current search/sort query string). --}}
                {{ $classrooms->links() }}
            </div>
        </div>

    </div>

@endsection