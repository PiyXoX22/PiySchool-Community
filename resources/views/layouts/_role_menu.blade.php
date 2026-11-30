{{--
    Role-Based Sidebar Navigation Menu Partial
    Purpose: Renders role-specific sidebar links and collapsible submenu groups inside layouts/app.blade.php.
    Key variables:
      - $menuRole: Active user role name resolved from session('role') or the authenticated user's first assigned role.
      - Inherited Alpine.js state from <html>: sidebarCollapsed, accentColor, accentClasses, toggleSidebar().
    Main user actions:
      - Expand or collapse grouped modules (HR, Academic, Library, Administration Archive) and navigate to role-authorized routes.
--}}
@php
    // Resolve the active role from session first, falling back to the user's primary Spatie role
    $menuRole = session('role') ?? auth()->user()?->roles?->first()?->name ?? '';
@endphp

{{-- ================= 1. PRINCIPAL (KEPALA SEKOLAH) & SCHOOL ADMIN ================= --}}
@if(in_array($menuRole, ['Kepala Sekolah', 'Admin'], true))
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        {{ $menuRole === 'Kepala Sekolah' ? 'Pimpinan & Operasional' : 'Administrasi Sekolah' }}
    </h3>

    <a href="{{ route('school.announcements.index') }}"
        class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
        :class="{{ request()->routeIs('school.announcements.*') ? "'active'" : "'normal'" }} == 'active'
            ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
            : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
        :title="sidebarCollapsed ? 'Pengumuman Sekolah' : ''">
        <x-heroicon-o-megaphone class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Pengumuman Sekolah</span>
    </a>

    {{-- Principal-only Monthly Executive Report (opens print-ready PDF view in a new tab without SPA interception) --}}
    @if($menuRole === 'Kepala Sekolah')
        <a href="{{ route('kepsek.executive-report') }}" target="_blank" data-no-spa
            class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200 text-slate-600 dark:text-slate-400"
            :class="accentClasses[accentColor].hoverText"
            :title="sidebarCollapsed ? 'Laporan Eksekutif PDF' : ''">
            <x-heroicon-o-document-chart-bar class="w-5 h-5 flex-shrink-0" />
            <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Laporan Eksekutif PDF</span>
        </a>
    @endif

    {{-- Submenu Group: Human Resources & Staffing --}}
    <div x-data="{ open: {{ request()->routeIs(['teachers.*', 'users.index-employee*', 'users.create-employee', 'users.edit-employee', 'staff-attendances.*', 'teacher-evaluations.*']) ? 'true' : 'false' }} }">
        <button type="button" @click="sidebarCollapsed ? toggleSidebar() : open = !open"
            class="w-full flex items-center justify-between px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
            :class="{{ request()->routeIs(['teachers.*', 'users.index-employee*', 'staff-attendances.*', 'teacher-evaluations.*']) ? "'active'" : "'normal'" }} == 'active'
                ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
                : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
            :title="sidebarCollapsed ? 'Kepegawaian & SDM' : ''">
            <div class="flex items-center gap-3.5">
                <x-heroicon-o-user-group class="w-5 h-5 flex-shrink-0" />
                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Kepegawaian &amp; SDM</span>
            </div>
            <svg x-show="!sidebarCollapsed" xmlns="http://www.w3.org/2000/svg"
                class="w-4 h-4 transition-transform duration-300" :class="{ 'rotate-180': open }" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div x-show="open && !sidebarCollapsed" x-transition class="pl-9 pr-2 mt-1 space-y-1">
            <a href="{{ route('teachers.index') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-md text-[12px] transition duration-150"
                :class="{{ request()->routeIs('teachers.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">
                <span>Data Dewan Guru</span>
            </a>
            <a href="{{ route('users.index-employee') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-md text-[12px] transition duration-150"
                :class="{{ request()->routeIs('users.index-employee*', 'users.create-employee', 'users.edit-employee') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">
                <span>Karyawan &amp; Staf</span>
            </a>
            <a href="{{ route('staff-attendances.index') }}"
                class="flex items-center gap-3 px-3 py-2 rounded-md text-[12px] transition duration-150"
                :class="{{ request()->routeIs('staff-attendances.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">
                <span>Presensi Guru &amp; Staf</span>
            </a>
            @if($menuRole === 'Kepala Sekolah')
                <a href="{{ route('teacher-evaluations.index') }}"
                    class="flex items-center gap-3 px-3 py-2 rounded-md text-[12px] transition duration-150"
                    :class="{{ request()->routeIs('teacher-evaluations.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">
                    <span>Evaluasi Kinerja Guru</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Submenu Group: Academic Structure, Students, Attendance & E-Report --}}
    <div x-data="{ open: {{ request()->routeIs(['academic-years.*', 'semesters.*', 'departments.*', 'classrooms.*', 'subjects.*', 'curriculums.*', 'schedules.*', 'courses.*', 'materials.*', 'assignments.*', 'students.*', 'users.index-parent*', 'users.create-parent', 'users.edit-parent', 'promotions.*', 'attendances.*', 'grades.*']) ? 'true' : 'false' }} }">
        <button type="button" @click="sidebarCollapsed ? toggleSidebar() : open = !open"
            class="w-full flex items-center justify-between px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
            :class="{{ request()->routeIs(['academic-years.*', 'semesters.*', 'departments.*', 'classrooms.*', 'subjects.*', 'curriculums.*', 'schedules.*', 'courses.*', 'students.*', 'users.index-parent*', 'promotions.*', 'attendances.*', 'grades.*']) ? "'active'" : "'normal'" }} == 'active'
                ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
                : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
            :title="sidebarCollapsed ? 'Akademik & Kesiswaan' : ''">
            <div class="flex items-center gap-3.5">
                <x-heroicon-o-academic-cap class="w-5 h-5 flex-shrink-0" />
                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Akademik &amp; Kesiswaan</span>
            </div>
            <svg x-show="!sidebarCollapsed" xmlns="http://www.w3.org/2000/svg"
                class="w-4 h-4 transition-transform duration-300" :class="{ 'rotate-180': open }" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div x-show="open && !sidebarCollapsed" x-transition class="pl-9 pr-2 mt-1 space-y-1">
            <a href="{{ route('academic-years.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('academic-years.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Tahun Ajaran</a>
            <a href="{{ route('semesters.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('semesters.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Semester</a>
            <a href="{{ route('departments.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('departments.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Jurusan / Program</a>
            <a href="{{ route('classrooms.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('classrooms.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Kelas &amp; Tingkat</a>
            <a href="{{ route('subjects.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('subjects.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Mata Pelajaran</a>
            <a href="{{ route('curriculums.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('curriculums.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Kurikulum</a>
            <a href="{{ route('schedules.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('schedules.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Jadwal Pelajaran</a>
            <a href="{{ route('courses.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('courses.*', 'materials.*', 'assignments.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Kelas &amp; Materi Ajar</a>
            <a href="{{ route('students.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('students.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Data Siswa</a>
            <a href="{{ route('users.index-parent') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('users.index-parent*', 'users.create-parent', 'users.edit-parent') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Data Wali Murid</a>
            <a href="{{ route('promotions.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('promotions.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Kenaikan Kelas</a>
            <a href="{{ route('attendances.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('attendances.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Presensi Siswa</a>
            <a href="{{ route('grades.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('grades.index', 'grades.manage') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Input Nilai Rapor</a>
            <a href="{{ route('grades.report-cards') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('grades.report-cards') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Cetak E-Rapor PDF</a>
        </div>
    </div>

    {{-- Submenu Group: School Library --}}
    <div x-data="{ open: {{ request()->routeIs('library.*') ? 'true' : 'false' }} }">
        <button type="button" @click="sidebarCollapsed ? toggleSidebar() : open = !open"
            class="w-full flex items-center justify-between px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
            :class="{{ request()->routeIs('library.*') ? "'active'" : "'normal'" }} == 'active'
                ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
                : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
            :title="sidebarCollapsed ? 'Perpustakaan' : ''">
            <div class="flex items-center gap-3.5">
                <x-heroicon-o-book-open class="w-5 h-5 flex-shrink-0" />
                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Perpustakaan</span>
            </div>
            <svg x-show="!sidebarCollapsed" xmlns="http://www.w3.org/2000/svg"
                class="w-4 h-4 transition-transform duration-300" :class="{ 'rotate-180': open }" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div x-show="open && !sidebarCollapsed" x-transition class="pl-9 pr-2 mt-1 space-y-1">
            <a href="{{ route('library.books.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('library.books.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Katalog Buku</a>
            <a href="{{ route('library.borrowings.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('library.borrowings.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Sirkulasi Peminjaman</a>
            <a href="{{ route('library.categories.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('library.categories.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Kategori Buku</a>
        </div>
    </div>

    {{-- Submenu Group: Administration Archive & Correspondence (TU) --}}
    <div x-data="{ open: {{ request()->routeIs('arsip.*') ? 'true' : 'false' }} }">
        <button type="button" @click="sidebarCollapsed ? toggleSidebar() : open = !open"
            class="w-full flex items-center justify-between px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
            :class="{{ request()->routeIs('arsip.*') ? "'active'" : "'normal'" }} == 'active'
                ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
                : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
            :title="sidebarCollapsed ? 'Arsip & Surat TU' : ''">
            <div class="flex items-center gap-3.5">
                <x-heroicon-o-archive-box class="w-5 h-5 flex-shrink-0" />
                <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Arsip &amp; Surat TU</span>
            </div>
            <svg x-show="!sidebarCollapsed" xmlns="http://www.w3.org/2000/svg"
                class="w-4 h-4 transition-transform duration-300" :class="{ 'rotate-180': open }" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div x-show="open && !sidebarCollapsed" x-transition class="pl-9 pr-2 mt-1 space-y-1">
            <a href="{{ route('arsip.documents.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('arsip.documents.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Dokumen Digital</a>
            <a href="{{ route('arsip.incoming.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('arsip.incoming.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Surat Masuk</a>
            <a href="{{ route('arsip.outgoing.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('arsip.outgoing.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Surat Keluar</a>
            <a href="{{ route('arsip.categories.index') }}" class="block px-3 py-2 rounded-md text-[12px] transition"
                :class="{{ request()->routeIs('arsip.categories.*') ? 'true' : 'false' }} ? accentClasses[accentColor].subActive : 'text-slate-500 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/50 ' + accentClasses[accentColor].hoverText">Kategori Arsip</a>
        </div>
    </div>

    {{-- Section: School Settings & Role Access Configuration --}}
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Konfigurasi
    </h3>

    <a href="{{ route('settings.index') }}"
        class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
        :class="{{ request()->routeIs('settings.*') ? "'active'" : "'normal'" }} == 'active'
            ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
            : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
        :title="sidebarCollapsed ? 'Pengaturan Sekolah' : ''">
        <x-heroicon-o-cog-6-tooth class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Identitas, Kop &amp; TTD</span>
    </a>

    @if($menuRole === 'Kepala Sekolah')
        <a href="{{ route('roles.index') }}"
            class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition-all duration-200"
            :class="{{ request()->routeIs('roles.*') ? "'active'" : "'normal'" }} == 'active'
                ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text
                : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText"
            :title="sidebarCollapsed ? 'Jabatan & Hak Akses' : ''">
            <x-heroicon-o-shield-check class="w-5 h-5 flex-shrink-0" />
            <span x-show="!sidebarCollapsed" x-transition.opacity.duration.200>Jabatan &amp; Hak Akses</span>
        </a>
    @endif

{{-- ================= 2. ACADEMIC STAFF (STAF AKADEMIK) ================= --}}
@elseif(in_array($menuRole, ['Akademik', 'Staf Akademik'], true))
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Kurikulum &amp; Akademik
    </h3>

    <a href="{{ route('academic-years.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('academic-years.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-calendar class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Tahun Ajaran</span>
    </a>
    <a href="{{ route('semesters.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('semesters.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-clock class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Semester</span>
    </a>
    <a href="{{ route('departments.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('departments.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-rectangle-stack class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Jurusan / Program</span>
    </a>
    <a href="{{ route('classrooms.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('classrooms.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-squares-2x2 class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kelas &amp; Rombel</span>
    </a>
    <a href="{{ route('subjects.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('subjects.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-bookmark-square class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Mata Pelajaran</span>
    </a>
    <a href="{{ route('curriculums.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('curriculums.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-document-text class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kurikulum</span>
    </a>
    <a href="{{ route('schedules.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('schedules.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-calendar-days class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Jadwal Pelajaran</span>
    </a>
    <a href="{{ route('courses.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('courses.*', 'materials.*', 'assignments.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-academic-cap class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kelas &amp; Materi Ajar</span>
    </a>
    <a href="{{ route('teachers.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('teachers.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-user-group class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Data Guru</span>
    </a>
    <a href="{{ route('students.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('students.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-users class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Data Siswa</span>
    </a>
    <a href="{{ route('users.index-parent') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('users.index-parent*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-identification class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Data Wali Murid</span>
    </a>
    <a href="{{ route('promotions.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('promotions.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-arrow-trending-up class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kenaikan Kelas</span>
    </a>
    <a href="{{ route('attendances.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('attendances.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-qr-code class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Siswa</span>
    </a>
    <a href="{{ route('grades.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('grades.index', 'grades.manage') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-pencil-square class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Input Nilai Rapor</span>
    </a>
    <a href="{{ route('grades.report-cards') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('grades.report-cards') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-printer class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Cetak E-Rapor PDF</span>
    </a>
    <a href="{{ route('staff-attendances.index') }}" class="flex items-center gap-3.5 px-4 py-2.5 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('staff-attendances.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-finger-print class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Staf</span>
    </a>

{{-- ================= 3. TEACHER / GURU PORTAL ================= --}}
@elseif(in_array($menuRole, ['Teacher', 'Guru'], true))
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Portal Mengajar
    </h3>

    <a href="{{ route('schedules.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('schedules.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-calendar-days class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Jadwal Mengajar</span>
    </a>
    <a href="{{ route('courses.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('courses.*', 'materials.*', 'assignments.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-book-open class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kelas, Materi &amp; Tugas</span>
    </a>
    <a href="{{ route('attendances.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('attendances.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-qr-code class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Token Kelas</span>
    </a>
    <a href="{{ route('grades.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('grades.index', 'grades.manage') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-pencil-square class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Input Nilai Rapor</span>
    </a>
    <a href="{{ route('grades.report-cards') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('grades.report-cards') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-printer class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Cetak E-Rapor PDF</span>
    </a>
    <a href="{{ route('students.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('students.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-users class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Data Siswa</span>
    </a>
    <a href="{{ route('promotions.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('promotions.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-arrow-trending-up class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kenaikan Kelas</span>
    </a>
    <a href="{{ route('staff-attendances.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('staff-attendances.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-finger-print class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Kehadiran Saya</span>
    </a>
    <a href="{{ route('teacher-evaluations.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('teacher-evaluations.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-clipboard-document-check class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Evaluasi &amp; Supervisi</span>
    </a>

{{-- ================= 4. STUDENT / SISWA PORTAL ================= --}}
@elseif(in_array($menuRole, ['Student', 'Siswa'], true))
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Portal Siswa
    </h3>

    <a href="{{ route('attendances.student-portal') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('attendances.student-portal') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-qr-code class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Token 6 Karakter</span>
    </a>
    <a href="{{ route('courses.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('courses.*', 'materials.*', 'assignments.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-book-open class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kelas, Materi &amp; Tugas</span>
    </a>
    <a href="{{ route('grades.report-cards') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('grades.report-cards') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-document-text class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">E-Rapor PDF Saya</span>
    </a>

{{-- ================= 5. PARENT / GUARDIAN (WALI MURID) PORTAL ================= --}}
@elseif(in_array($menuRole, ['Parent', 'Orang Tua', 'Wali'], true))
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Portal Wali Murid
    </h3>

    <a href="{{ route('grades.report-cards') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('grades.report-cards') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-document-text class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">E-Rapor PDF Anak</span>
    </a>

{{-- ================= 6. LIBRARIAN (PUSTAKAWAN) ================= --}}
@elseif($menuRole === 'Pustakawan')
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Perpustakaan Sekolah
    </h3>

    <a href="{{ route('library.books.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('library.books.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-book-open class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Katalog Buku</span>
    </a>
    <a href="{{ route('library.borrowings.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('library.borrowings.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-arrows-right-left class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Sirkulasi Peminjaman</span>
    </a>
    <a href="{{ route('library.categories.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('library.categories.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-tag class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kategori Koleksi</span>
    </a>
    <a href="{{ route('staff-attendances.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('staff-attendances.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-finger-print class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Staf</span>
    </a>

{{-- ================= 7. ARCHIVE OFFICER (PETUGAS ARSIP) ================= --}}
@elseif($menuRole === 'Petugas Arsip')
    <h3 x-show="!sidebarCollapsed" x-transition.opacity.duration.200
        class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-bold mb-2 mt-4 px-3">
        Arsip &amp; Persuratan TU
    </h3>

    <a href="{{ route('arsip.documents.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('arsip.documents.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-document-text class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Arsip Dokumen Digital</span>
    </a>
    <a href="{{ route('arsip.incoming.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('arsip.incoming.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-inbox-arrow-down class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Agenda Surat Masuk</span>
    </a>
    <a href="{{ route('arsip.outgoing.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('arsip.outgoing.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-paper-airplane class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Agenda Surat Keluar</span>
    </a>
    <a href="{{ route('arsip.categories.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('arsip.categories.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-folder class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Kategori Arsip</span>
    </a>
    <a href="{{ route('staff-attendances.index') }}" class="flex items-center gap-3.5 px-4 py-3 rounded-lg text-[12px] font-medium transition"
        :class="{{ request()->routeIs('staff-attendances.*') ? "'active'" : "'normal'" }} == 'active' ? accentClasses[accentColor].activeBg + ' font-semibold ' + accentClasses[accentColor].text : 'text-slate-600 dark:text-slate-400 ' + accentClasses[accentColor].hoverText">
        <x-heroicon-o-finger-print class="w-5 h-5 flex-shrink-0" />
        <span x-show="!sidebarCollapsed">Presensi Staf</span>
    </a>
@endif

<div class="pb-6"></div>
