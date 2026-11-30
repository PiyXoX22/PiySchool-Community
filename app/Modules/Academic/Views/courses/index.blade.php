{{-- 
    View: app\Modules\Academic\Views\courses\index.blade.php
    Purpose: Listing page for courses in the Academic module (table, search, pagination and row actions).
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
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Kelas E-learning
                </h1>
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
                    E-learning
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
                                d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.168.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Kelas E-learning
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Kelola pemetaan guru, kelas, dan mata pelajaran untuk pembelajaran daring.
                        </p>
                    </div>
                </div>

                {{-- Action Button --}}
                <div class="flex items-center gap-2.5">
                    @if(session('role') === 'Kepala Sekolah' || session('role') === 'Admin')
                        <a href="{{ route('courses.create') }}"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                            </svg>
                            <span>Tambah Kelas</span>
                        </a>
                    @endif
                    <a href="{{ route('export.pdf.universal', ['model' => 'Course']) }}" data-queue-export="true" data-export-title="Rekapitulasi Kelas E-Learning (PDF)"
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
                <form method="GET" action="{{ route('courses.index') }}">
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
                                placeholder="Cari pelajaran, kelas, atau guru"
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 pl-9 pr-4 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 transition-all"
                                :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                        </div>
                        <button type="submit"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl transition">
                            Cari
                        </button>
                        @if(request('search'))
                            <a href="{{ route('courses.index') }}"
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
                            <th
                                class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Mata Pelajaran
                            </th>
                            <th
                                class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Kelas
                            </th>
                            <th
                                class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Pengajar (Guru)
                            </th>
                            <th
                                class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    {{-- Table body: rows are generated from the collection passed by the controller. --}}
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                        @forelse($courses as $item)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-3.5 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                    {{ $courses->firstItem() + $loop->index }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $item->subject->name ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">
                                        {{ $item->subject->code ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold"
                                        :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text">
                                        {{ $item->classroom->name ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $item->teacher->user->name ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">
                                        NIP: {{ $item->teacher->nip ?? '-' }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-center gap-3">
                                        @if(session('role') === 'Teacher')
                                            {{-- Teacher Presensi Token Actions --}}
                                            @if($item->activeAttendanceToken)
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-green-100 text-green-800 dark:bg-green-950/50 dark:text-green-400">
                                                        Token: {{ $item->activeAttendanceToken->token }}
                                                    </span>
                                                    {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                                                    <form action="{{ route('courses.close-attendance', $item->id) }}" method="POST"
                                                        class="inline">
                                                        {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                        @csrf
                                                        <button type="submit"
                                                            class="px-2 py-1 bg-red-600 hover:bg-red-700 text-white/90 rounded-lg text-xs font-semibold transition whitespace-nowrap">
                                                            Tutup
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                                                <form action="{{ route('courses.open-attendance', $item->id) }}" method="POST"
                                                    class="inline">
                                                    {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                    @csrf
                                                    <button type="submit"
                                                        class="px-3 py-1.5 text-white rounded-lg text-xs font-bold transition whitespace-nowrap hover:-translate-y-0.5 active:translate-y-0 shadow-sm" :class="accentClasses[accentColor].solidBtn">
                                                        Buka Presensi
                                                    </button>
                                                </form>
                                            @endif
                                        @elseif(session('role') === 'Student')
                                            {{-- Student Attendance Submission --}}
                                            @php
                                                $student = \App\Modules\Academic\Models\Student::where('user_id', auth()->id())->first();
                                                $isPresent = $student ? \App\Modules\Academic\Models\Attendance::where('attendable_type', \App\Modules\Academic\Models\Student::class)
                                                    ->where('attendable_id', $student->id)
                                                    ->where('date', date('Y-m-d'))
                                                    ->where('status', 'present')
                                                    ->exists() : false;
                                            @endphp

                                            @if($isPresent)
                                                <span
                                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-green-500 text-white">
                                                    Hadir
                                                </span>
                                            @elseif($item->activeAttendanceToken)
                                                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                                                <form action="{{ route('courses.submit-attendance', $item->id) }}" method="POST"
                                                    class="flex items-center gap-2">
                                                    {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                    @csrf
                                                    <input type="text" name="token" placeholder="Token" required
                                                        class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-lg px-2 py-1 text-xs w-20 text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-blue-500/50 focus:outline-none transition-all uppercase">
                                                    <button type="submit"
                                                        class="px-2.5 py-1 text-white rounded-lg text-xs font-bold transition hover:-translate-y-0.5 active:translate-y-0 shadow-sm" :class="accentClasses[accentColor].solidBtn">
                                                        Kirim
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-400 dark:text-slate-500 italic">Kelas Belum
                                                    Dibuka</span>
                                            @endif
                                        @else
                                            {{-- Admin / Default Actions --}}
                                            {{-- Edit --}}
                                            <a href="{{ route('courses.edit', $item->id) }}"
                                                class="group p-1 text-slate-400 transition-colors"
                                                :class="accentClasses[accentColor].hoverText" title="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2" stroke="currentColor"
                                                    class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                                </svg>
                                            </a>

                                            {{-- Delete --}}
                                            <form action="{{ route('courses.destroy', $item->id) }}" method="POST" class="inline">
                                                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                @csrf
                                                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                                                @method('DELETE')
                                                <button type="submit"
                                                    onclick="return confirm('Yakin ingin menghapus kelas e-learning ini?')"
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
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        {{-- Empty state: shown when there are no records to display. --}}
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                                    Belum ada data kelas e-learning.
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
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $courses->firstItem() ?? 0 }}</span>
                -
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $courses->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $courses->total() ?? 0 }}</span>
                data
            </div>
            <div class="w-full sm:w-auto flex justify-center sm:justify-end dark:text-slate-300">
                {{-- Pagination links (keep the current search/sort query string). --}}
                {{ $courses->links() }}
            </div>
        </div>

    </div>

@endsection