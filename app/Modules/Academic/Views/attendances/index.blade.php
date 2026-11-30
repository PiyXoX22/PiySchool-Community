{{--
    Attendance Classroom Directory Page
    Purpose: Displays all active classrooms as cards so teachers/admins can open daily attendance management or export a school-wide PDF report.
    Key variables:
      - $classrooms (Collection or LengthAwarePaginator): List of Classroom models (id, name, capacity).
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - Export a full attendance PDF report across all classrooms (route('export.pdf.universal', ['model' => 'Attendance'])).
      - Select a classroom card to manage manual attendance or student token sessions (route('attendances.manage', $room->id)).
      - Paginate through classrooms when multiple pages exist.
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Presensi Kehadiran Siswa
                </h1>
            </div>

            {{-- Breadcrumb Trail --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Presensi</span>
            </div>
        </div>


        {{-- Active Classrooms Card Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">
            {{-- Card Header: Section Title & Universal PDF Export Button --}}
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                        :class="accentClasses[accentColor].activeBg">
                        <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Daftar Kelas Aktif
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Pilih kelas untuk mengelola presensi harian atau membuka sesi token mandiri siswa.
                        </p>
                    </div>
                </div>

                {{-- Export All Attendance PDF Button --}}
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('export.pdf.universal', ['model' => 'Attendance']) }}" data-queue-export="true" data-export-title="Rekapitulasi Presensi Seluruh Kelas (PDF)"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Cetak PDF</span>
                    </a>
                </div>
            </div>

            {{-- Classroom Cards Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-5">
                @forelse($classrooms as $room)
                    <div
                        class="bg-slate-50 dark:bg-slate-800/40 rounded-xl p-5 border border-slate-100 dark:border-slate-800 hover:shadow-md transition-all duration-200">
                        <div class="flex items-center justify-between mb-3">
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold font-mono bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                                {{ $room->name }}
                            </span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"
                                stroke="currentColor" class="w-5 h-5 text-indigo-600 dark:text-indigo-400">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.03 0 1.9.693 2.166 1.638m-7.377 2.24c-.068.21-.113.43-.131.656a.75.75 0 0 1-.75.688H5.25a2.25 2.25 0 0 0-2.25 2.25v10.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-.899m-11.9-10.584c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 7.5 2.25H9c1.03 0 1.9.693 2.166 1.638" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                            Kelas {{ $room->name }}
                        </h3>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mb-4">
                            Kapasitas: {{ $room->capacity ?? '-' }} Siswa
                        </p>
                        {{-- Navigate to Classroom Attendance Management --}}
                        <a href="{{ route('attendances.manage', $room->id) }}"
                            class="w-full inline-flex items-center justify-center gap-1.5 h-9 text-white text-xs font-semibold rounded-xl transition-all duration-200 shadow-sm hover:shadow-md hover:-translate-y-0.5 active:scale-95" :class="accentClasses[accentColor].bg">
                            <span>Kelola Presensi</span>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                                stroke="currentColor" class="w-3 h-3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    </div>
                @empty
                    {{-- Empty Classrooms State --}}
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm col-span-full">
                        Belum ada kelas yang terdaftar.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Pagination Links (Rendered only when $classrooms is paginated) --}}
        @if(isset($classrooms) && method_exists($classrooms, 'hasPages') && $classrooms->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 rounded-2xl mt-4">
                {{ $classrooms->links() }}
            </div>
        @endif

    </div>

@endsection