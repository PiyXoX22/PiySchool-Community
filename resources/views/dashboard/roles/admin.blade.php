{{--
    Partial: School Admin Dashboard (dashboard/roles/admin.blade.php)
    Purpose: Provides School Administrators with an overview of master data KPIs, student distribution per classroom, recent user accounts, quick operator shortcuts, and recent system activity logs.
    Key Variables:
      - $school: Current school model (displays $school->name).
      - $todayStaffAttendance: Today's staff attendance record for the logged-in admin (if checked in).
      - $totalUsers, $totalSiswa, $totalGuru, $totalClassrooms, $totalSubjects, $totalBooks, $totalDocuments: Master data summary counters.
      - $classroomStats: Collection of classrooms with student counts.
      - $recentUsers: Recently created user accounts.
      - $recentLogs: Recent operator/system activity log entries.
    Main User Actions:
      - Record daily staff self check-in.
      - Navigate to classroom, employee, student, teacher, library, settings, import, attendance, and announcement modules.
--}}
<div class="space-y-6">
    {{-- Page Header: Role Badge, School Title, Staff Self Check-In & Total Account Summary --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-cog-6-tooth class="w-3.5 h-3.5" />
                    Admin Sekolah
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Pusat Data Pokok &amp; Administrasi Sekolah
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pengelolaan akun pengguna, rombongan belajar, mata pelajaran, serta audit aktivitas operasional harian.
            </p>
        </div>

        {{-- Staff Check-In Status / Button & Total Registered Accounts Badge --}}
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
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 px-5 py-3 rounded-2xl shadow-sm flex items-center gap-4">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                    <x-heroicon-o-identification class="w-5 h-5" />
                </div>
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Akun Terdaftar</span>
                    <span class="text-xl font-extrabold text-slate-900 dark:text-white">{{ number_format($totalUsers ?? 0) }} Pengguna</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Master Data Operational KPI Cards (4-Column Grid) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Total Students --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Data Siswa</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalSiswa ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Terindeks pada Rombel</p>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-academic-cap class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Total Teachers & Staff --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Guru &amp; Pegawai</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalGuru ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Akun pendidik aktif</p>
            </div>
            <div class="w-12 h-12 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-user-group class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: Total Classrooms & Subjects --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rombongan Belajar</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalClassrooms ?? 0) }} Kelas</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ number_format($totalSubjects ?? 0) }} Mata pelajaran</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-building-office-2 class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 4: Library Books & E-Archive Documents --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pustaka &amp; E-Arsip</p>
                <h2 class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ number_format($totalBooks ?? 0) }} Buku</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ number_format($totalDocuments ?? 0) }} dokumen arsip TU</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <x-heroicon-o-book-open class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Content Grid: Classroom Distribution, Recent Accounts, Quick Actions & Activity Logs --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Classroom Capacity & Recent School Accounts --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Student Distribution per Classroom Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Sebaran Siswa per Rombongan Belajar</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Ringkasan populasi kelas aktif untuk penataan administrasi.</p>
                    </div>
                    <a href="{{ route('classrooms.index') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                        Kelola Kelas
                    </a>
                </div>

                @if(($classroomStats ?? collect([]))->isEmpty())
                    {{-- Empty State: No Classrooms Registered --}}
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada data rombongan belajar terdaftar.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($classroomStats as $cls)
                            <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg font-bold text-xs flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                                        {{ strtoupper(substr($cls->name, 0, 3)) }}
                                    </div>
                                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $cls->name }}</span>
                                </div>
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700">
                                    {{ number_format($cls->students_count ?? 0) }} Siswa
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Recent School User Accounts Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Akun Sekolah Terbaru</h3>
                    <a href="{{ route('users.index-employee') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                        Daftar Pegawai
                    </a>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($recentUsers ?? [] as $u)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-full bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 flex items-center justify-center text-xs font-bold shrink-0">
                                    {{ strtoupper(substr($u->name ?? 'U', 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $u->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $u->email }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400">
                                {{ ucfirst($u->status ?? 'active') }}
                            </span>
                        </div>
                    @empty
                        {{-- Empty State: No Users Found --}}
                        <p class="text-xs text-slate-400 py-4 text-center">Belum ada akun terdaftar.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column (1/3 width): Operator Quick Actions & System Activity Logs --}}
        <div class="space-y-6">
            {{-- Operator Quick Action Grid --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-3">Aksi Cepat Operator</h3>
                <div class="grid grid-cols-2 gap-2.5">
                    <a href="{{ route('students.index') }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-center group">
                        <x-heroicon-o-user-plus class="w-5 h-5 mx-auto mb-1 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Data Siswa</span>
                    </a>
                    <a href="{{ route('teachers.index') }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-center group">
                        <x-heroicon-o-users class="w-5 h-5 mx-auto mb-1 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Data Guru</span>
                    </a>
                    <a href="{{ route('library.books.index') }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-center group">
                        <x-heroicon-o-book-open class="w-5 h-5 mx-auto mb-1 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Perpustakaan</span>
                    </a>
                    <a href="{{ route('settings.index') }}" class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 hover:bg-slate-100 dark:hover:bg-slate-800 transition text-center group">
                        <x-heroicon-o-wrench-screwdriver class="w-5 h-5 mx-auto mb-1 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">Pengaturan</span>
                    </a>
                    <a href="{{ route('students.index') }}#import" class="btn-accent-soft p-3 rounded-xl transition text-center hover:-translate-y-0.5 active:translate-y-0 shadow-sm" :class="accentClasses[accentColor].softBtn">
                        <x-heroicon-o-arrow-up-tray class="w-5 h-5 mx-auto mb-1" />
                        <span class="text-[11px] font-bold">Import Siswa</span>
                    </a>
                    <a href="{{ route('staff-attendances.index') }}" class="btn-accent-soft p-3 rounded-xl transition text-center hover:-translate-y-0.5 active:translate-y-0 shadow-sm" :class="accentClasses[accentColor].softBtn">
                        <x-heroicon-o-clock class="w-5 h-5 mx-auto mb-1" />
                        <span class="text-[11px] font-bold">Absen Pegawai</span>
                    </a>
                    <a href="{{ route('school.announcements.index') }}" class="btn-accent-soft col-span-2 p-2.5 rounded-xl transition flex items-center justify-center gap-2"
                        :class="accentClasses[accentColor].softBtn">
                        <x-heroicon-o-megaphone class="w-4 h-4" />
                        <span class="text-[11px] font-bold">Siarkan Pengumuman Sekolah</span>
                    </a>
                </div>
            </div>

            {{-- Recent Operator Activity Logs Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-3">Log Aktivitas Operator</h3>
                <div class="space-y-3">
                    @forelse($recentLogs ?? [] as $log)
                        <div class="flex items-start gap-2.5 text-xs">
                            <x-heroicon-o-clock class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" />
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $log->description }}</p>
                                <p class="text-[11px] text-slate-400">
                                    {{ $log->user_name ?? 'Sistem' }} &bull; {{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    @empty
                        {{-- Empty State: No Activity Logs Recorded --}}
                        <p class="text-xs text-slate-400 text-center py-4">Belum ada log aktivitas tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

