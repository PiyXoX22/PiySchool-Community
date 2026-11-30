{{--
    Report Card Grade Entry Criteria View
    Purpose: Lets teachers or admins choose the target classroom, subject, academic year, and semester before opening the grade entry sheet.
    Key variables:
      - $classrooms: Collection of Classroom models.
      - $subjects: Collection of Subject models (with name and code).
      - $academicYears: Collection of AcademicYear models.
      - $semesters: Collection of Semester models.
      - $grades: Optional paginator if passed to the view.
    Main user actions:
      - Select grading criteria and submit via GET to `grades.manage` to open the grading sheet.
      - Jump directly to the E-Report PDF printing page (`grades.report-cards`).
--}}
@extends('layouts.app')

@section('content')

    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Page Header (Title & Right-Aligned Breadcrumb) --}}
        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Input Nilai Rapor</h1>
            </div>

            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Nilai Rapor</span>
            </div>
        </div>

        {{-- Report Card Criteria Selection Card --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Card Header with Print E-Report Shortcut --}}
            <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-all duration-300"
                         :class="accentClasses[accentColor].activeBg">
                        <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-slate-800 dark:text-white">Pilih Kriteria Penilaian</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Tentukan kelas, mata pelajaran, dan semester untuk input nilai rapor.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('grades.report-cards') }}"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-xs sm:text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak E-Rapor Siswa (PDF)</span>
                    </a>
                </div>
            </div>

            {{-- Criteria Filter Form Body --}}
            <form action="{{ route('grades.manage') }}" method="GET" class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Classroom Dropdown --}}
                    <div>
                        <label for="classroom_id"
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Kelas
                        </label>
                        <select name="classroom_id" id="classroom_id" required
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2"
                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($classrooms as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Subject Dropdown --}}
                    <div>
                        <label for="subject_id"
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Mata Pelajaran
                        </label>
                        <select name="subject_id" id="subject_id" required
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2"
                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($subjects as $item)
                                <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Academic Year Dropdown --}}
                    <div>
                        <label for="academic_year_id"
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Tahun Akademik
                        </label>
                        <select name="academic_year_id" id="academic_year_id" required
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2"
                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                            <option value="">-- Pilih Tahun Akademik --</option>
                            @foreach($academicYears as $item)
                                <option value="{{ $item->id }}">{{ $item->year }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Semester Dropdown --}}
                    <div>
                        <label for="semester_id"
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Semester
                        </label>
                        <select name="semester_id" id="semester_id" required
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2"
                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                            <option value="">-- Pilih Semester --</option>
                            @foreach($semesters as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Form Submit Button --}}
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit"
                        class="flex items-center justify-center gap-2 px-6 h-10 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200"
                        :class="accentClasses[accentColor].bg">
                        <span>Buka Lembar Penilaian</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>

        {{-- Optional Pagination Links --}}
        @if(isset($grades) && method_exists($grades, 'hasPages') && $grades->hasPages())
            <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 rounded-2xl mt-4">
                {{ $grades->links() }}
            </div>
        @endif

    </div>

@endsection