{{--
    Principal Executive Dashboard (Kepala Sekolah — PiySchool Community Edition)
    Purpose: Unified leadership control panel for monitoring school readiness, student/teacher counts,
             staff attendance, teacher evaluations, library circulation, digital archive/mail stats,
             semester grade locking, and school-wide announcements.
    Key variables:
      - $school             (object|null): Current school record ($school->name).
      - $setupProgressPct   (int):         Percentage (0-100) of initial school setup completed.
      - $setupDoneCount     (int):         Number of completed setup checklist steps (out of 5).
      - $setupChecklist     (array):       Checklist steps with 'route', 'done', and 'label'.
      - $totalSiswa         (int):         Active students count.
      - $totalClassrooms    (int):         Active classrooms/rombel count.
      - $totalGuru          (int):         Active teachers count.
      - $totalSubjects      (int):         Active subjects count.
      - $persenKehadiran    (string):      Formatted staff attendance percentage.
      - $kehadiranSubLabel  (string|null): Subtitle explaining attendance period/counts.
      - $evalAvgScore       (float|int):   Average teacher evaluation score.
      - $evalCount          (int):         Total submitted evaluation records.
      - $totalBooks         (int):         Library book titles count.
      - $borrowedBooksCount (int):         Currently borrowed library items count.
      - $totalDocuments     (int):         Digital archive documents count.
      - $incomingMailsCount (int):         Incoming mail log count.
      - $outgoingMailsCount (int):         Outgoing mail log count.
      - $activeSemester     (object|null): Current active semester with id, name, and is_locked flag.
      - $gradesCount        (int):         Total recorded grade entries in the active semester.
      - $schoolAnnouncements (iterable):   Active internal school announcements.
    Main user actions:
      - Run 1-click initial academic year/semester/classroom setup when readiness < 100%.
      - Open school announcements manager or download executive PDF report.
      - Lock or unlock the active semester for teacher grade input, and open E-Rapor / promotions.
      - Jump to library, digital archive, school settings, staff password reset, evaluations, or roles.
--}}
<div class="space-y-6"
    x-data="{ showQuickSetup: {{ ($setupProgressPct ?? 100) < 100 ? 'true' : 'false' }} }">

    {{-- Executive Principal Header & Primary Action Buttons --}}
    <div class="animate-entrance stagger-1 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-academic-cap class="w-3.5 h-3.5" />
                    Kepala Sekolah
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    <x-heroicon-o-building-library class="w-3.5 h-3.5" />
                    {{ $school->name ?? 'Sekolah' }}
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    <x-heroicon-o-shield-check class="w-3.5 h-3.5" />
                    Community Edition (AGPL-3.0)
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Dashboard Pimpinan &amp; Tata Kelola Sekolah
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pantau operasional akademik, kehadiran guru &amp; staf, perpustakaan, persuratan TU, dan E-Rapor dalam satu panel terpadu.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('school.announcements.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-sm transition">
                <i class="fa-solid fa-bullhorn" :class="accentClasses[accentColor].text"></i>
                <span>Pengumuman Sekolah</span>
            </a>
            <a href="{{ route('kepsek.executive-report') }}" target="_blank" data-no-spa
                class="btn-accent inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-extrabold shadow-md transition"
                :class="accentClasses[accentColor].bg">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Laporan Eksekutif (PDF)</span>
            </a>
        </div>
    </div>

    {{-- School Readiness Checklist & 1-Click Academic Year Quick Setup (Shown Until 100% Complete) --}}
    @if(($setupProgressPct ?? 100) < 100)
        <div class="bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 dark:from-indigo-950/30 dark:via-slate-900 dark:to-slate-900 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        Checklist Kesiapan Sekolah ({{ $setupDoneCount ?? 0 }}/5 Selesai — {{ $setupProgressPct ?? 0 }}%)
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                        Lengkapi fondasi data sekolah agar seluruh guru, staf, siswa, dan wali murid siap menggunakan portal.
                    </p>
                </div>
                {{-- Alpine Toggle Button for Collapsing/Expanding the Quick Setup Guide --}}
                <button type="button" @click="showQuickSetup = !showQuickSetup"
                    class="btn-accent-soft px-3.5 py-2 rounded-xl text-xs font-bold self-start md:self-auto"
                    :class="accentClasses[accentColor].softBtn">
                    <span x-text="showQuickSetup ? 'Sembunyikan Panduan' : 'Tampilkan Setup Cepat'"></span>
                </button>
            </div>

            {{-- Setup Completion Progress Bar --}}
            <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500" :class="accentClasses[accentColor].bg"
                    style="width: {{ $setupProgressPct ?? 0 }}%"></div>
            </div>

            {{-- Collapsible Setup Checklist & 1-Click Generator Form --}}
            <div x-show="showQuickSetup" x-transition class="space-y-4">
                {{-- 5-Step Readiness Checklist Links --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                    @foreach($setupChecklist ?? [] as $item)
                        <a href="{{ $item['route'] }}"
                            class="p-3 rounded-xl border text-xs font-bold flex items-center gap-2.5 transition {{ $item['done'] ? 'bg-emerald-50/80 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-indigo-400' }}">
                            <span class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 {{ $item['done'] ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-500' }}">
                                <i class="fa-solid {{ $item['done'] ? 'fa-check' : 'fa-arrow-right' }} text-[10px]"></i>
                            </span>
                            <span class="leading-tight">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>

                {{-- 1-Click Academic Year, Semester, Major & Standard Classroom Generator Form --}}
                <form action="{{ route('kepsek.quick-setup') }}" method="POST"
                    class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200/80 dark:border-indigo-900/60 flex flex-col lg:flex-row lg:items-end gap-3">
                    @csrf
                    <div class="flex-1">
                        <span class="text-xs font-extrabold block" :class="accentClasses[accentColor].text">
                            <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> 1-Klik Setup Awal Tahun Ajaran, Semester &amp; Kelas Standar
                        </span>
                        <p class="text-[11px] text-slate-500 mt-0.5">Otomatis membuat Tahun Ajaran aktif, Semester Ganjil/Genap, Jurusan, &amp; Rombel awal tanpa duplikat.</p>
                    </div>
                    <div class="flex flex-wrap sm:flex-nowrap items-end gap-2">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Jenjang</label>
                            <select name="school_level"
                                class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                                <option value="paud">PAUD / TK (KB, TK A–B)</option>
                                <option value="sd">SD / MI (Kls 1–6)</option>
                                <option value="smp">SMP / MTs (VII–IX)</option>
                                <option value="sma" selected>SMA / MA (X–XII)</option>
                                <option value="smk">SMK (RPL/TKJ/AKL)</option>
                                <option value="kuliah">Perguruan Tinggi / Kuliah (Smt 1–8)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tahun Ajaran</label>
                            <input type="text" name="academic_year_name" value="{{ date('Y') }}/{{ date('Y') + 1 }}"
                                required
                                class="w-32 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-mono font-bold">
                        </div>
                        <button type="submit"
                            class="btn-accent px-4 py-2 rounded-xl text-white text-xs font-extrabold shadow-sm transition whitespace-nowrap"
                            :class="accentClasses[accentColor].bg">
                            Buat Otomatis
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Executive KPI Summary Cards (6 Metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
        {{-- KPI 1: Active Students & Classrooms --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Siswa Aktif</p>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalSiswa ?? 0) }}</h3>
                <p class="text-[10px] text-slate-400 mt-0.5">{{ number_format($totalClassrooms ?? 0) }} Rombel</p>
            </div>
            <div class="w-10 h-10 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-users class="w-5 h-5" />
            </div>
        </div>

        {{-- KPI 2: Teachers & Subjects --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Dewan Guru</p>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalGuru ?? 0) }}</h3>
                <p class="text-[10px] text-slate-400 mt-0.5">{{ number_format($totalSubjects ?? 0) }} Mapel</p>
            </div>
            <div class="w-10 h-10 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-user-group class="w-5 h-5" />
            </div>
        </div>

        {{-- KPI 3: Staff Attendance Percentage --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Hadir Staf</p>
                <h3 class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $persenKehadiran ?? '0%' }}</h3>
                <p class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[115px]" title="{{ $kehadiranSubLabel ?? '' }}">{{ $kehadiranSubLabel ?? 'Hari ini' }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-check-badge class="w-5 h-5" />
            </div>
        </div>

        {{-- KPI 4: Teacher Evaluation Score --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Skor Evaluasi</p>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">
                    {{ ($evalAvgScore ?? 0) > 0 ? (($evalAvgScore > 5) ? $evalAvgScore . '/100' : $evalAvgScore . '/5') : number_format($evalCount ?? 0) }}
                </h3>
                <p class="text-[10px] text-slate-400 mt-0.5">{{ number_format($evalCount ?? 0) }} penilaian</p>
            </div>
            <div class="w-10 h-10 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-star class="w-5 h-5" />
            </div>
        </div>

        {{-- KPI 5: Library Titles & Borrowed Books --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Perpustakaan</p>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalBooks ?? 0) }} Judul</h3>
                <p class="text-[10px] text-slate-400 mt-0.5">{{ number_format($borrowedBooksCount ?? 0) }} dipinjam</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <x-heroicon-o-book-open class="w-5 h-5" />
            </div>
        </div>

        {{-- KPI 6: Digital Archive Documents & Mail Logs --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">E-Arsip &amp; TU</p>
                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalDocuments ?? 0) }} Berkas</h3>
                <p class="text-[10px] text-slate-400 mt-0.5">{{ number_format(($incomingMailsCount ?? 0) + ($outgoingMailsCount ?? 0)) }} agenda surat</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-cyan-50 dark:bg-cyan-950/40 text-cyan-600 dark:text-cyan-400 flex items-center justify-center">
                <x-heroicon-o-archive-box class="w-5 h-5" />
            </div>
        </div>
    </div>

    {{-- Main Split Grid (Left: Academic Control & Operational Modules | Right: Shortcuts & Announcements) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width) --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Active Semester Lock & E-Rapor Control Card --}}
            @if(!empty($activeSemester))
                <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kendali Semester &amp; E-Rapor</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ !empty($activeSemester->is_locked) ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' }}">
                                {{ !empty($activeSemester->is_locked) ? 'Nilai Terkunci (Final)' : 'Terbuka untuk Input Guru' }}
                            </span>
                        </div>
                        <h4 class="text-base font-extrabold text-slate-900 dark:text-white mt-1">
                            Semester {{ $activeSemester->name }} &bull; {{ number_format($gradesCount ?? 0) }} Entri Nilai Tercatat
                        </h4>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('grades.report-cards') }}"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                            Cetak E-Rapor
                        </a>
                        <a href="{{ route('promotions.index') }}"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                            Kenaikan Kelas
                        </a>
                        {{-- Toggle Semester Grade Lock Form with Browser Confirmation --}}
                        <form action="{{ route('kepsek.semester.toggle-lock', $activeSemester->id) }}" method="POST"
                            class="inline"
                            onsubmit="return confirm('{{ !empty($activeSemester->is_locked) ? 'Buka kembali kunci nilai semester ini?' : 'Kunci nilai semester ini agar tidak bisa diubah lagi oleh guru?' }}')">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold text-white transition shadow-sm" :class="!empty($activeSemester->is_locked) ? 'bg-amber-600 hover:bg-amber-700' : accentClasses[accentColor].solidBtn">
                                <i class="fa-solid {{ !empty($activeSemester->is_locked) ? 'fa-lock-open' : 'fa-lock' }} mr-1"></i>
                                {{ !empty($activeSemester->is_locked) ? 'Buka Kunci' : 'Kunci Semester' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Operational Module Summary Cards (Library & Digital Archive / Mail) --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- School Library Summary --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Perpustakaan Sekolah</span>
                        <h4 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalBooks ?? 0) }} Judul Buku</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ number_format($borrowedBooksCount ?? 0) }} transaksi peminjaman sedang berlangsung.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('library.books.index') }}" class="px-3 py-1.5 rounded-xl text-white text-[11px] font-bold transition" :class="accentClasses[accentColor].bg">Katalog Buku</a>
                        <a href="{{ route('library.borrowings.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-bold">Sirkulasi</a>
                    </div>
                </div>

                {{-- Correspondence & Digital Archive Summary --}}
                <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Tata Persuratan &amp; E-Arsip</span>
                        <h4 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalDocuments ?? 0) }} Dokumen</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ number_format($incomingMailsCount ?? 0) }} surat masuk &bull; {{ number_format($outgoingMailsCount ?? 0) }} surat keluar.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('arsip.documents.index') }}" class="px-3 py-1.5 rounded-xl text-white text-[11px] font-bold transition" :class="accentClasses[accentColor].bg">Dokumen Digital</a>
                        <a href="{{ route('arsip.outgoing.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-bold">Agenda Surat</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column (1/3 width): Strategic Leadership Shortcuts & Active Announcements --}}
        <div class="space-y-4">
            {{-- 1-Click Leadership Controls Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-2.5">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Kendali Pimpinan 1-Klik</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 pb-2 border-b border-slate-100 dark:border-slate-800">
                    Pintasan cepat pengaturan identitas sekolah, kepegawaian, dan supervisi guru.
                </p>

                <a href="{{ route('settings.index') }}"
                    class="flex items-center justify-between p-3 rounded-xl border transition group"
                    :class="accentClasses[accentColor].softBtn">
                    <div class="flex items-center gap-3">
                        <x-heroicon-o-cog-6-tooth class="w-5 h-5" />
                        <div>
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100 block">Identitas, Kop Surat &amp; E-Signature</span>
                            <span class="text-[10px] font-semibold" :class="accentClasses[accentColor].text">Logo &amp; tanda tangan digital rapor PDF</span>
                        </div>
                    </div>
                    <x-heroicon-o-chevron-right class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" />
                </a>

                <a href="{{ route('users.index-employee') }}"
                    class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 hover:bg-slate-100 dark:hover:bg-slate-800 transition group">
                    <div class="flex items-center gap-3">
                        <x-heroicon-o-users class="w-5 h-5 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Staf &amp; Reset Sandi Cepat</span>
                    </div>
                    <x-heroicon-o-chevron-right class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                </a>

                <a href="{{ route('teacher-evaluations.index') }}"
                    class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 hover:bg-slate-100 dark:hover:bg-slate-800 transition group">
                    <div class="flex items-center gap-3">
                        <x-heroicon-o-clipboard-document-list class="w-5 h-5 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Evaluasi &amp; Kinerja Guru</span>
                    </div>
                    <x-heroicon-o-chevron-right class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                </a>

                <a href="{{ route('roles.index') }}"
                    class="flex items-center justify-between p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 hover:bg-slate-100 dark:hover:bg-slate-800 transition group">
                    <div class="flex items-center gap-3">
                        <x-heroicon-o-shield-check class="w-5 h-5 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Manajemen Jabatan &amp; Hak Akses</span>
                    </div>
                    <x-heroicon-o-chevron-right class="w-4 h-4 text-slate-400 group-hover:translate-x-0.5 transition-transform" />
                </a>
            </div>

            {{-- Active Internal School Announcements Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Pengumuman Sekolah Aktif</h4>
                    <a href="{{ route('school.announcements.index') }}" class="link-accent text-[11px] font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">+ Buat Baru</a>
                </div>
                @forelse($schoolAnnouncements ?? [] as $ann)
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $ann->title }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-2">{{ $ann->content }}</p>
                    </div>
                @empty
                    {{-- Empty State When No Active Announcements Exist --}}
                    <p class="text-xs text-slate-400">Belum ada pengumuman internal aktif. Siarkan info libur/ujian/rapat ke warga sekolah dalam 1 klik.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
