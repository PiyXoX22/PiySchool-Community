{{--
    Partial: Academic & Curriculum Staff Dashboard (dashboard/roles/akademik.blade.php)
    Purpose: Provides Academic Staff with curriculum KPIs, active academic year/semester context, recent class schedules, department lists, and quick links to academic modules.
    Key Variables:
      - $school: Current school model (displays $school->name).
      - $todayStaffAttendance: Today's staff attendance record for the logged-in user (if checked in).
      - $activeAcademicYear / $activeSemester: Active academic period models.
      - $totalClassrooms, $totalSubjects, $totalSchedules, $totalGrades: Curriculum KPI counters.
      - $recentSchedules: Recent lesson schedule records (subject, classroom, teacher, day, start/end time).
      - $departments: List of study programs/departments with codes.
    Main User Actions:
      - Record daily staff self check-in.
      - Inspect recent class schedules and navigate to schedules, academic years, curriculums, subjects, classrooms, grades, and PDF report cards.
--}}
<div class="space-y-6">
    {{-- Page Header: Role Badge, Title, Staff Check-In & Active Academic Period Card --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-book-open class="w-3.5 h-3.5" />
                    Staf Akademik &amp; Kurikulum
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Dashboard Kurikulum, Rombel &amp; Jadwal Pelajaran
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Koordinasi tahun ajaran aktif, distribusi mata pelajaran, jadwal KBM, serta pemantauan nilai E-Rapor sekolah.
            </p>
        </div>

        {{-- Staff Check-In Status / Button & Active Academic Period Summary --}}
        <div class="flex flex-wrap items-center gap-2.5">
            @if(!empty($todayStaffAttendance))
                <span class="btn-accent-soft inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold shadow-xs" :class="accentClasses[accentColor].softBtn">
                    <span class="w-2 h-2 rounded-full" :class="accentClasses[accentColor].bg"></span>
                    Hadir &bull; {{ $todayStaffAttendance->check_in_time ? substr((string) $todayStaffAttendance->check_in_time, 0, 5) : 'Tercatat' }}
                </span>
            @else
                <form action="{{ route('staff-attendances.self-checkin') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn-accent inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition active:scale-95" :class="accentClasses[accentColor].solidBtn">
                        <x-heroicon-o-finger-print class="w-4 h-4" />
                        Check-In Masuk
                    </button>
                </form>
            @endif
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 px-5 py-3 rounded-2xl shadow-sm text-right">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Periode Akademik Aktif</span>
                <h3 class="text-base font-extrabold mt-0.5 transition-colors" :class="accentClasses[accentColor].text">
                    {{ $activeAcademicYear->name ?? date('Y') . '/' . (date('Y') + 1) }} &bull;
                    Semester {{ $activeSemester->name ?? 'Ganjil' }}
                </h3>
            </div>
        </div>
    </div>

    {{-- Curriculum KPI Cards (4-Column Grid) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Active Classrooms --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rombel Aktif</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalClassrooms ?? 0) }} Kelas</h2>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-squares-2x2 class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Subjects Count --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Mata Pelajaran</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalSubjects ?? 0) }} Mapel</h2>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-bookmark-square class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: Scheduled Teaching Sessions --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Jadwal KBM</p>
                <h2 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($totalSchedules ?? 0) }} Sesi</h2>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-calendar-days class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 4: Recorded E-Rapor Grade Entries --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Entri E-Rapor</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalGrades ?? 0) }} Nilai</h2>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <x-heroicon-o-academic-cap class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Content Grid: Recent Teaching Schedules Table & Departments / Academic Quick Links --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Recent Teaching Schedules Table --}}
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Jadwal Pelajaran Terbaru</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Daftar sesi pelajaran yang telah dijadwalkan untuk kelas aktif.</p>
                </div>
                <a href="{{ route('schedules.index') }}" class="text-xs font-bold hover:underline" :class="accentClasses[accentColor].text">
                    Kelola Jadwal &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase">
                            <th class="pb-2.5">Mata Pelajaran</th>
                            <th class="pb-2.5">Kelas</th>
                            <th class="pb-2.5">Guru Pengampu</th>
                            <th class="pb-2.5 text-right">Hari &amp; Jam</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentSchedules ?? [] as $sched)
                            <tr>
                                <td class="py-3 font-bold text-slate-900 dark:text-white">{{ $sched->subject_name ?? '-' }}</td>
                                <td class="py-3 text-slate-600 dark:text-slate-300">{{ $sched->classroom_name ?? '-' }}</td>
                                <td class="py-3 text-slate-500">{{ $sched->teacher_name ?? '-' }}</td>
                                <td class="py-3 text-right font-mono text-slate-600 dark:text-slate-300">
                                    {{ $sched->day }} &bull; {{ substr((string) $sched->start_time, 0, 5) }}–{{ substr((string) $sched->end_time, 0, 5) }}
                                </td>
                            </tr>
                        @empty
                            {{-- Empty State: No Schedules Created Yet --}}
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">Belum ada jadwal pelajaran terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right Column (1/3 width): Study Programs / Departments & Academic Module Shortcuts --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Program Studi / Jurusan</h3>
            <div class="space-y-2">
                @forelse($departments ?? [] as $dept)
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $dept->name }}</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded transition-colors" :class="accentClasses[accentColor].badge">{{ $dept->code }}</span>
                    </div>
                @empty
                    {{-- Empty State: No Departments Recorded --}}
                    <p class="text-xs text-slate-400">Belum ada jurusan tercatat.</p>
                @endforelse
            </div>

            {{-- Quick Navigation Grid to Core Academic Modules --}}
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 grid grid-cols-2 gap-2">
                <a href="{{ route('academic-years.index') }}" class="btn-accent-soft px-3 py-2 rounded-xl text-xs font-bold text-center transition-colors shadow-sm hover:opacity-90" :class="accentClasses[accentColor].softBtn">Tahun Ajaran</a>
                <a href="{{ route('curriculums.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold text-center hover:opacity-90">Kurikulum</a>
                <a href="{{ route('subjects.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold text-center hover:opacity-90">Mata Pelajaran</a>
                <a href="{{ route('classrooms.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold text-center hover:opacity-90">Kelola Rombel</a>
                <a href="{{ route('grades.index') }}" class="btn-accent-soft px-3 py-2 rounded-xl text-xs font-bold text-center hover:opacity-90 transition shadow-sm" :class="accentClasses[accentColor].softBtn">Nilai E-Rapor</a>
                <a href="{{ route('grades.report-cards') }}" class="btn-accent-soft px-3 py-2 rounded-xl text-xs font-bold text-center hover:opacity-90 transition shadow-sm" :class="accentClasses[accentColor].softBtn">Cetak Rapor PDF</a>
            </div>
        </div>
    </div>
</div>
