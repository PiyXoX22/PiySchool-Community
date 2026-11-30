{{--
    Parent / Guardian Dashboard (Portal Wali Murid)
    Purpose: Allows parents/guardians to monitor their linked children's profiles, grade averages,
             recent report card scores, class schedules, and official school announcements.
    Key variables:
      - $school              (object|null): Current school info ($school->name).
      - $registeredChildren  (int):         Number of student profiles linked to this parent account.
      - $avgChildScore       (float|int):   Average report card score across recorded entries.
      - $totalGradesRecorded (int):         Total number of recorded report card grade entries.
      - $children            (iterable):    Collection/array of linked child student models.
      - $recentChildGrades   (iterable):    Latest grade records for the linked children.
      - $childSchedules      (iterable):    Class schedule items for the linked children.
      - $schoolAnnouncements (iterable):    Active school announcements.
    Main user actions:
      - Open the full E-Rapor portal via route('grades.report-cards').
      - Print/view an individual child's E-Rapor PDF via route('grades.report-card.print', $child->id).
--}}
<div class="space-y-6">
    {{-- Page Header & Primary E-Rapor Action --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-users class="w-3.5 h-3.5" />
                    Portal Wali Murid
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Pemantauan Akademik Putra-Putri
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pantau jadwal pelajaran, perkembangan nilai, pengumuman resmi sekolah, dan unduh E-Rapor PDF putra-putri Anda.
            </p>
        </div>

        <a href="{{ route('grades.report-cards') }}" class="btn-accent inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition"
            :class="accentClasses[accentColor].bg">
            <x-heroicon-o-document-text class="w-4 h-4" />
            Lihat &amp; Cetak E-Rapor Anak
        </a>
    </div>

    {{-- Parent KPI Summary Cards (3 Metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- KPI 1: Linked Children Count --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Anak Terhubung</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($registeredChildren ?? 0) }} Siswa</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Terdaftar di akun wali</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-user-group class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Average Child Score --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Nilai</p>
                <h2 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ ($totalGradesRecorded ?? 0) > 0 ? number_format($avgChildScore ?? 0, 1) : '-' }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ number_format($totalGradesRecorded ?? 0) }} entri nilai rapor</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-academic-cap class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: E-Rapor PDF Availability --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Akses E-Rapor PDF</p>
                <h2 class="text-xl font-extrabold mt-1 transition-colors" :class="accentClasses[accentColor].text">Tersedia</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Cetak rapor resmi kapan saja</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-document-chart-bar class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Two-Column Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Linked Children Profiles & Recent Grades --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Linked Children Profile Cards --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <x-heroicon-o-identification class="w-5 h-5 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span>Profil Anak Terhubung</span>
                    </h3>
                    <a href="{{ route('grades.report-cards') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                        Buka E-Rapor
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($children ?? [] as $child)
                        <div class="p-4 border border-slate-100 dark:border-slate-800 rounded-xl flex items-center gap-4 bg-slate-50 dark:bg-slate-800/50">
                            <div class="w-12 h-12 rounded-full flex items-center justify-center font-extrabold text-lg flex-shrink-0 transition-colors" :class="accentClasses[accentColor].softBtn">
                                {{ strtoupper(substr(data_get($child, 'user.name', 'A'), 0, 1)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-slate-900 dark:text-white text-sm truncate">
                                    {{ data_get($child, 'user.name', 'Tanpa Nama') }}
                                </h4>
                                <p class="text-[11px] text-slate-500 font-mono mt-0.5">
                                    NISN: {{ data_get($child, 'nisn', '-') }} &bull; {{ data_get($child, 'classroom.name', 'Kelas Aktif') }}
                                </p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <a href="{{ route('grades.report-card.print', $child->id) }}" target="_blank" data-no-spa
                                        class="px-2.5 py-0.5 text-[10px] font-bold rounded-full transition-colors" :class="accentClasses[accentColor].badge">
                                        Lihat E-Rapor PDF &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        {{-- Empty State When No Student Profiles Are Linked --}}
                        <div class="col-span-2 py-6 text-center text-slate-400 text-xs font-semibold">
                            Belum ada profil anak terhubung dengan akun Wali Murid ini.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Recent Report Card Grades Table --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Capaian Nilai Terbaru</h3>
                    <a href="{{ route('grades.report-cards') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                        Cetak E-Rapor Lengkap
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase">
                                <th class="pb-2.5">Nama Siswa</th>
                                <th class="pb-2.5">Mata Pelajaran</th>
                                <th class="pb-2.5 text-center">Nilai Akhir</th>
                                <th class="pb-2.5 text-right">Predikat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($recentChildGrades ?? [] as $g)
                                <tr>
                                    <td class="py-3 font-bold text-slate-900 dark:text-white">{{ $g->student_name ?? '-' }}</td>
                                    <td class="py-3 text-slate-600 dark:text-slate-300">{{ $g->subject_name ?? '-' }}</td>
                                    <td class="py-3 text-center font-mono font-bold text-slate-800 dark:text-slate-200">{{ number_format((float) ($g->final_score ?? 0), 1) }}</td>
                                    <td class="py-3 text-right">
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">{{ $g->predicate ?? '-' }}</span>
                                    </td>
                                </tr>
                            @empty
                                {{-- Empty State When No Grades Are Published Yet --}}
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada nilai rapor yang diterbitkan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Right Column (1/3 width): Child Class Schedule & School Announcements --}}
        <div class="space-y-6">
            {{-- Child Weekly Class Schedule Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-3">Jadwal Kelas Anak</h3>
                <div class="space-y-2.5">
                    @forelse($childSchedules ?? [] as $sched)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $sched->subject_name ?? '-' }}</span>
                                <span class="text-[11px] font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ substr((string) $sched->start_time, 0, 5) }} - {{ substr((string) $sched->end_time, 0, 5) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $sched->day }} &bull; {{ $sched->teacher_name ?? 'Guru Pengampu' }}</p>
                        </div>
                    @empty
                        {{-- Empty State When No Class Schedules Are Available --}}
                        <p class="text-xs text-slate-400 py-4 text-center">Jadwal pelajaran anak belum tersedia.</p>
                    @endforelse
                </div>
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
