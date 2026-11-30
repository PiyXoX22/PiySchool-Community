{{--
    Student Dashboard (Portal Siswa)
    Purpose: Learning hub for students displaying enrolled subject count, assignments, attendance rate,
             average grade, recent assignment table, weekly class schedule, quick shortcuts, and announcements.
    Key variables:
      - $school              (object|null): Current school info ($school->name).
      - $studentProfile      (object|null): Student profile containing classroom_name.
      - $totalCourses        (int):         Number of courses enrolled in the student's classroom.
      - $totalAssignments    (int):         Total assignments from subject teachers.
      - $attendanceRate      (string):      Student's attendance rate for the current semester.
      - $gradesCount         (int):         Number of graded subjects.
      - $avgScore            (float|int):   Average student score across graded subjects.
      - $recentAssignments   (iterable):    Latest class assignments with title, subject_name, and due_date.
      - $studentSchedules    (iterable):    Weekly class schedule entries for the student.
      - $schoolAnnouncements (iterable):    Active school announcements.
    Main user actions:
      - Open the 6-character token attendance portal via route('attendances.student-portal').
      - Browse enrolled courses and learning materials via route('courses.index').
      - View and print official E-Rapor PDFs via route('grades.report-cards').
--}}
<div class="space-y-6">
    {{-- Page Header & Student Token Attendance CTA --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-academic-cap class="w-3.5 h-3.5" />
                    Portal Siswa
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
                @if(!empty($studentProfile->classroom_name))
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors" :class="accentClasses[accentColor].badge">
                        Kelas {{ $studentProfile->classroom_name }}
                    </span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Pusat Belajar, Jadwal Kelas &amp; E-Rapor Siswa
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pantau jadwal pelajaran harian, lakukan presensi token 6 karakter, akses materi kelas, dan unduh E-Rapor PDF resmi Anda.
            </p>
        </div>

        <a href="{{ route('attendances.student-portal') }}" class="btn-accent inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition"
            :class="accentClasses[accentColor].bg">
            <x-heroicon-o-qr-code class="w-4 h-4" />
            Presensi Token 6 Karakter
        </a>
    </div>

    {{-- Student KPI Summary Cards (4 Metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Enrolled Subjects / Courses --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Mata Pelajaran</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalCourses ?? 0) }} Kelas</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Terdaftar di rombel Anda</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-book-open class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Class Assignments Count --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tugas Kelas</p>
                <h2 class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ number_format($totalAssignments ?? 0) }} Tugas</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Dari guru pengampu</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <x-heroicon-o-clipboard-document-list class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: Semester Attendance Rate --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Tingkat Kehadiran</p>
                <h2 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $attendanceRate ?? '0%' }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Semester berjalan</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-calendar-days class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 4: Average Score --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai</p>
                <h2 class="text-2xl font-extrabold mt-1 transition-colors" :class="accentClasses[accentColor].text">{{ ($gradesCount ?? 0) > 0 ? number_format($avgScore ?? 0, 1) : '-' }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ number_format($gradesCount ?? 0) }} mapel dinilai</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-academic-cap class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Two-Column Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Recent Assignments Table & Class Schedule --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Recent Class Assignments Table --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Daftar Tugas Kelas Terbaru</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Penugasan dari guru pengampu mata pelajaran di kelas Anda.</p>
                    </div>
                    <a href="{{ route('courses.index') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                        Buka Kelas &amp; Materi
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase">
                                <th class="pb-2.5">Judul Tugas</th>
                                <th class="pb-2.5">Mata Pelajaran</th>
                                <th class="pb-2.5 text-right">Tenggat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($recentAssignments ?? [] as $task)
                                <tr>
                                    <td class="py-3 font-bold text-slate-900 dark:text-white">{{ $task->title }}</td>
                                    <td class="py-3 text-slate-600 dark:text-slate-300">{{ $task->subject_name ?? '-' }}</td>
                                    <td class="py-3 text-right text-slate-500 dark:text-slate-400">
                                        {{ $task->due_date ? \Carbon\Carbon::parse($task->due_date)->format('d M Y') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                {{-- Empty State When No Assignments Exist --}}
                                <tr>
                                    <td colspan="3" class="py-6 text-center text-slate-400">Belum ada tugas pelajaran terbaru.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Student Weekly Class Schedule Grid --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-3">Jadwal Pelajaran Kelas</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($studentSchedules ?? [] as $sched)
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $sched->subject_name ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $sched->day }} &bull; {{ $sched->teacher_name ?? 'Guru Mapel' }}</p>
                            </div>
                            <span class="text-[11px] font-mono font-bold transition-colors" :class="accentClasses[accentColor].text">
                                {{ substr((string) $sched->start_time, 0, 5) }} - {{ substr((string) $sched->end_time, 0, 5) }}
                            </span>
                        </div>
                    @empty
                        {{-- Empty State When No Class Schedules Are Available --}}
                        <p class="col-span-2 text-xs text-slate-400 py-4 text-center">Jadwal pelajaran kelas belum tersedia.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column (1/3 width): Quick Learning Links & School Announcements --}}
        <div class="space-y-6">
            {{-- Quick Learning & E-Rapor Shortcuts Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-2.5">
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-1">Akses Belajar &amp; Rapor</h3>
                <a href="{{ route('attendances.student-portal') }}" class="btn-accent-soft flex items-center justify-between p-3 rounded-xl transition text-xs font-bold shadow-sm" :class="accentClasses[accentColor].softBtn">
                    <span>Input Token Presensi (6 Karakter)</span>
                    <x-heroicon-o-arrow-right class="w-4 h-4" />
                </a>
                <a href="{{ route('grades.report-cards') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold text-slate-700 dark:text-slate-200">
                    <span>Lihat &amp; Cetak E-Rapor PDF</span>
                    <x-heroicon-o-arrow-right class="w-4 h-4 text-slate-400" />
                </a>
                <a href="{{ route('courses.index') }}" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs font-semibold text-slate-700 dark:text-slate-200">
                    <span>Daftar Mata Pelajaran &amp; Materi</span>
                    <x-heroicon-o-arrow-right class="w-4 h-4 text-slate-400" />
                </a>
            </div>

            {{-- School Announcements Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Pengumuman Sekolah</h4>
                @forelse($schoolAnnouncements ?? [] as $ann)
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $ann->title }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2">{{ $ann->content }}</p>
                    </div>
                @empty
                    {{-- Empty State When No Announcements Exist --}}
                    <p class="text-xs text-slate-400">Belum ada pengumuman terbaru dari sekolah.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
