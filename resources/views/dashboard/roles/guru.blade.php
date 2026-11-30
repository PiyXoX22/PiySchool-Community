{{--
    Teacher Dashboard (Portal Guru & Pengajar)
    Purpose: Main workspace for teachers to check in, launch today's class attendance/grading in 1 click,
             review teaching KPIs, inspect their weekly schedule, and manage courses/materials.
    Key variables:
      - $school               (object|null): Current school info ($school->name).
      - $todayStaffAttendance (object|null): Today's staff check-in record if already checked in.
      - $todayDayIndo         (string|null): Localized Indonesian day name for today.
      - $todaySchedules       (Collection):  Teaching schedule items for today.
      - $activeAcademicYearId (int|null):    Active academic year ID for grade management links.
      - $activeSemesterId     (int|null):    Active semester ID for grade management links.
      - $totalClassrooms      (int):         Number of assigned classrooms.
      - $totalLessons         (int):         Weekly scheduled teaching sessions count.
      - $uploadedMaterials    (int):         Count of uploaded learning materials.
      - $assignmentsCount     (int):         Count of active student assignments.
      - $teachingSchedules    (iterable):    Full list of teaching schedules assigned to the teacher.
      - $recentCourses        (iterable):    Recent/active courses taught by the teacher.
    Main user actions:
      - Submit daily staff self check-in or open class attendance management.
      - Launch 1-click attendance or grade entry for today's scheduled sessions.
      - Browse weekly teaching schedules, open course materials, print E-Rapor PDFs, or view evaluations.
--}}
<div class="space-y-6">
    {{-- Page Header & Primary Teacher Actions --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-academic-cap class="w-3.5 h-3.5" />
                    Portal Guru &amp; Pengajar
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Ruang Kerja Mengajar, Presensi &amp; E-Rapor
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Kelola jadwal pelajaran kelas diampu, materi &amp; tugas kelas, presensi token 6 karakter, dan penilaian E-Rapor siswa.
            </p>
        </div>

        {{-- Staff Daily Check-In Status / Button & Attendance Portal Link --}}
        <div class="flex flex-wrap items-center gap-2.5">
            @if(!empty($todayStaffAttendance))
                <span class="btn-accent-soft inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold shadow-xs" :class="accentClasses[accentColor].softBtn">
                    <span class="w-2 h-2 rounded-full" :class="accentClasses[accentColor].bg"></span>
                    Hadir Hari Ini &bull; {{ $todayStaffAttendance->check_in_time ? substr((string) $todayStaffAttendance->check_in_time, 0, 5) : 'Tercatat' }}
                </span>
            @else
                <form action="{{ route('staff-attendances.self-checkin') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn-accent inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition active:scale-95" :class="accentClasses[accentColor].solidBtn">
                        <x-heroicon-o-finger-print class="w-4 h-4" />
                        Absen Masuk Hari Ini
                    </button>
                </form>
            @endif
            <a href="{{ route('attendances.index') }}" class="btn-accent inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition"
                :class="accentClasses[accentColor].bg">
                <x-heroicon-o-qr-code class="w-4 h-4" />
                Presensi Kelas
            </a>
        </div>
    </div>

    {{-- Today's Teaching Schedule Focus Strip (1-Click Attendance & Grade Entry) --}}
    <div class="bg-gradient-to-r rounded-2xl p-5 text-white shadow-sm"
         :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
            <div>
                <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-widest bg-white/15 px-2.5 py-0.5 rounded-full">
                    <x-heroicon-o-bolt class="w-3.5 h-3.5" /> Fokus KBM Hari Ini &bull; {{ $todayDayIndo ?? 'Hari Ini' }}
                </span>
                <h3 class="text-base sm:text-lg font-extrabold mt-1">Aksi 1-Klik Kelas Mengajar Hari Ini</h3>
            </div>
            <span class="text-xs font-semibold text-white/85">
                {{ ($todaySchedules ?? collect())->count() }} sesi terjadwal hari ini
            </span>
        </div>

        @if(($todaySchedules ?? collect())->isNotEmpty())
            {{-- Scheduled Sessions Grid for Today --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($todaySchedules as $sched)
                    @php
                        // Build direct grade-entry URL when classroom, subject, year, and semester IDs are all available; otherwise fall back to grades index.
                        $gradeUrl = (!empty($sched->classroom_id) && !empty($sched->subject_id) && !empty($activeAcademicYearId) && !empty($activeSemesterId))
                            ? route('grades.manage', [
                                'classroom_id' => $sched->classroom_id,
                                'subject_id' => $sched->subject_id,
                                'academic_year_id' => $activeAcademicYearId,
                                'semester_id' => $activeSemesterId,
                            ])
                            : route('grades.index');
                    @endphp
                    <div class="p-3.5 rounded-xl bg-white/10 backdrop-blur-sm border border-white/15 flex flex-col justify-between gap-2.5">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-white/20 text-[10px] font-extrabold">{{ $sched->classroom_name ?? '-' }}</span>
                                <span class="font-mono text-[11px] font-bold text-cyan-100">{{ substr((string) $sched->start_time, 0, 5) }} - {{ substr((string) $sched->end_time, 0, 5) }}</span>
                            </div>
                            <p class="text-sm font-extrabold mt-1.5 truncate">{{ $sched->subject_name ?? '-' }}</p>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            @if(!empty($sched->classroom_id))
                                <a href="{{ route('attendances.manage', $sched->classroom_id) }}"
                                   class="flex-1 text-center px-2.5 py-1.5 rounded-lg bg-white text-[11px] font-extrabold transition shadow-sm hover:opacity-90"
                                   :class="accentClasses[accentColor].text">
                                    1-Klik Presensi
                                </a>
                            @endif
                            <a href="{{ $gradeUrl }}"
                               class="flex-1 text-center px-2.5 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white text-[11px] font-bold transition">
                                Input Nilai
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Empty State When No Sessions Are Scheduled Today --}}
            <div class="p-3.5 rounded-xl bg-white/10 border border-white/15 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-white/90">
                <span>Tidak ada jadwal mengajar tatap muka pada hari {{ $todayDayIndo ?? 'ini' }}. Anda tetap dapat mengelola materi ajar atau input nilai E-Rapor.</span>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('courses.index') }}" class="px-3 py-1.5 rounded-lg bg-white font-bold text-[11px] transition shadow-sm hover:opacity-90" :class="accentClasses[accentColor].text">Kelas &amp; Materi</a>
                    <a href="{{ route('grades.index') }}" class="px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white font-bold text-[11px]">E-Rapor</a>
                </div>
            </div>
        @endif
    </div>

    {{-- Teacher KPI Summary Cards (4 Metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Assigned Classrooms --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Kelas Diampu</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalClassrooms ?? 0) }} Kelas</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Rombongan belajar aktif</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-building-office-2 class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Weekly Scheduled Teaching Sessions --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Sesi KBM Terjadwal</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalLessons ?? 0) }} Sesi</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Jadwal tatap muka mingguan</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-calendar-days class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: Uploaded Learning Materials --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Materi Ajar</p>
                <h2 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($uploadedMaterials ?? 0) }} Berkas</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Terunggah pada kelas ajar</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-document-text class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 4: Active Class Assignments --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tugas Kelas</p>
                <h2 class="text-2xl font-extrabold mt-1 transition-colors" :class="accentClasses[accentColor].text">{{ number_format($assignmentsCount ?? 0) }} Tugas</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Penugasan siswa aktif</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-clipboard-document-list class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Two-Column Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Full Teaching Schedule Table --}}
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Jadwal Mengajar &amp; Kelas Aktif</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Daftar sesi pelajaran yang diampu beserta ruang kelas dan jam mengajar.</p>
                </div>
                <a href="{{ route('grades.index') }}" class="text-xs font-bold hover:underline" :class="accentClasses[accentColor].text">
                    Input Nilai Rapor
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase">
                            <th class="pb-2.5">Mata Pelajaran</th>
                            <th class="pb-2.5">Rombel</th>
                            <th class="pb-2.5">Hari</th>
                            <th class="pb-2.5">Jam KBM</th>
                            <th class="pb-2.5 text-right">Aksi 1-Klik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($teachingSchedules ?? [] as $sched)
                            @php
                                // Build direct grade-entry URL for this row when academic context IDs exist; otherwise link to grades index.
                                $rowGradeUrl = (!empty($sched->classroom_id) && !empty($sched->subject_id) && !empty($activeAcademicYearId) && !empty($activeSemesterId))
                                    ? route('grades.manage', [
                                        'classroom_id' => $sched->classroom_id,
                                        'subject_id' => $sched->subject_id,
                                        'academic_year_id' => $activeAcademicYearId,
                                        'semester_id' => $activeSemesterId,
                                    ])
                                    : route('grades.index');
                            @endphp
                            <tr>
                                <td class="py-3 font-bold text-slate-900 dark:text-white">{{ $sched->subject_name ?? '-' }}</td>
                                <td class="py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold transition-colors" :class="accentClasses[accentColor].badge">
                                        {{ $sched->classroom_name ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 text-slate-600 dark:text-slate-300">{{ $sched->day }}</td>
                                <td class="py-3 font-mono font-semibold text-slate-700 dark:text-slate-200">
                                    {{ substr((string) $sched->start_time, 0, 5) }} - {{ substr((string) $sched->end_time, 0, 5) }}
                                </td>
                                <td class="py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        @if(!empty($sched->classroom_id))
                                            <a href="{{ route('attendances.manage', $sched->classroom_id) }}" class="btn-accent-soft px-2 py-1 rounded-lg text-[10px] font-bold transition" :class="accentClasses[accentColor].softBtn">
                                                Presensi
                                            </a>
                                        @endif
                                        <a href="{{ $rowGradeUrl }}" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 text-[10px] font-bold transition">
                                            Nilai
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            {{-- Empty State When No Teaching Schedules Are Assigned --}}
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada jadwal mengajar yang ditetapkan untuk akun guru ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right Column (1/3 width): Assigned Courses & Teacher Quick Shortcuts --}}
        <div class="space-y-6">
            {{-- Assigned Courses List Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Kelas Ajar Saya</h3>
                    <a href="{{ route('courses.index') }}" class="text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                        Kelola Kelas
                    </a>
                </div>
                <div class="space-y-2.5">
                    @forelse($recentCourses ?? [] as $course)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $course->subject_name ?? 'Mata Pelajaran' }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">Kelas {{ $course->classroom_name ?? '-' }}</p>
                            </div>
                            <a href="{{ route('materials.index', $course->id) }}" class="px-2.5 py-1 rounded-lg text-[10px] font-bold transition" :class="accentClasses[accentColor].softBtn">
                                Materi
                            </a>
                        </div>
                    @empty
                        {{-- Empty State When No Active Courses Exist --}}
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada kelas ajar aktif.</p>
                    @endforelse
                </div>
            </div>

            {{-- Teacher Quick Shortcuts Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-2.5">
                <h3 class="text-sm font-bold text-slate-900 dark:text-white mb-1">Aksi Cepat Pengajar</h3>
                <a href="{{ route('grades.report-cards') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold text-slate-700 dark:text-slate-200">
                    <span>Cetak E-Rapor PDF Siswa</span>
                    <x-heroicon-o-arrow-right class="w-4 h-4 text-slate-400" />
                </a>
                <a href="{{ route('staff-attendances.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold text-slate-700 dark:text-slate-200">
                    <span>Presensi Kehadiran Staf</span>
                    <x-heroicon-o-arrow-right class="w-4 h-4 text-slate-400" />
                </a>
                <a href="{{ route('teacher-evaluations.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold text-slate-700 dark:text-slate-200">
                    <span>Catatan Evaluasi &amp; Supervisi</span>
                    <x-heroicon-o-arrow-right class="w-4 h-4 text-slate-400" />
                </a>
            </div>
        </div>
    </div>
</div>
