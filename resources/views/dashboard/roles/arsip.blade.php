{{--
    Partial: Archive Officer Dashboard (dashboard/roles/arsip.blade.php)
    Purpose: Provides Archive Officers with digital archive KPIs, recent uploaded documents, recent incoming/outgoing mail agenda items, and quick creation shortcuts.
    Key Variables:
      - $school: Current school model (displays $school->name).
      - $todayStaffAttendance: Today's staff attendance record for the logged-in user (if checked in).
      - $totalDocuments, $totalIncoming, $totalOutgoing, $totalCategories: E-Archive and correspondence KPI counters.
      - $recentDocuments: Latest digital archive files with title, category, tags, and document date.
      - $recentIncoming / $recentOutgoing: Recent incoming and outgoing mail records.
    Main User Actions:
      - Record daily staff self check-in.
      - Create outgoing mail, incoming mail, or upload a new archive document.
      - Browse archive categories and outgoing mail lists.
--}}
<div class="space-y-6">
    {{-- Page Header: Role Badge, Title, Staff Check-In & Quick Creation Buttons --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-archive-box class="w-3.5 h-3.5" />
                    Tata Persuratan &amp; E-Arsip
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Repositori Dokumen &amp; Disposisi Surat Sekolah
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pengarsipan berkas digital terklasifikasi, pencatatan agenda surat masuk, dan nomor kendali surat keluar resmi.
            </p>
        </div>

        {{-- Staff Check-In & Quick Create Shortcuts (+ Outgoing Mail, + Incoming Mail, + Document) --}}
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($todayStaffAttendance))
                <span class="btn-accent-soft inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold shadow-xs" :class="accentClasses[accentColor].softBtn">
                    <span class="w-2 h-2 rounded-full" :class="accentClasses[accentColor].bg"></span>
                    Hadir &bull; {{ $todayStaffAttendance->check_in_time ? substr((string) $todayStaffAttendance->check_in_time, 0, 5) : 'Tercatat' }}
                </span>
            @else
                <form action="{{ route('staff-attendances.self-checkin') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn-accent inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition active:scale-95" :class="accentClasses[accentColor].solidBtn">
                        <x-heroicon-o-finger-print class="w-4 h-4" />
                        Check-In
                    </button>
                </form>
            @endif
            <a href="{{ route('arsip.outgoing.create') }}" class="btn-accent inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition"
                :class="accentClasses[accentColor].bg">
                <x-heroicon-o-paper-airplane class="w-4 h-4" />
                + Surat Keluar
            </a>
            <a href="{{ route('arsip.incoming.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                <x-heroicon-o-inbox-arrow-down class="w-4 h-4 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                + Surat Masuk
            </a>
            <a href="{{ route('arsip.documents.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                <x-heroicon-o-document-plus class="w-4 h-4 transition-colors" x-bind:class="accentClasses[accentColor].text" />
                + Dokumen
            </a>
        </div>
    </div>

    {{-- Archive & Correspondence KPI Cards (4-Column Grid) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Archived Digital Documents --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Dokumen Terarsip</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalDocuments ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Berkas digital tersimpan</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-teal-50 dark:bg-teal-950/40 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                <x-heroicon-o-document-text class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Incoming Mail Count --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Surat Masuk</p>
                <h2 class="text-2xl font-extrabold mt-1 transition-colors" :class="accentClasses[accentColor].text">{{ number_format($totalIncoming ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Korespondensi eksternal</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-inbox-arrow-down class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: Outgoing Mail Count --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Surat Keluar</p>
                <h2 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($totalOutgoing ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Surat resmi terbit</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-paper-airplane class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 4: Active Archive Folder Categories --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Klasifikasi Folder</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalCategories ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Kategori berkas aktif</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center">
                <x-heroicon-o-folder class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Content Grid: Recent E-Archive Documents Table & Recent Mail Agenda Feed --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Recent E-Archive Digital Files Table --}}
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Dokumen E-Arsip Terbaru</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">SK Kepala Sekolah, akreditasi, notulensi rapat, dan berkas legal sekolah.</p>
                </div>
                <a href="{{ route('arsip.categories.index') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                    Kategori Arsip
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase">
                            <th class="pb-2.5">Judul Dokumen</th>
                            <th class="pb-2.5">Kategori</th>
                            <th class="pb-2.5">Tag</th>
                            <th class="pb-2.5 text-right">Tanggal Berkas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentDocuments ?? [] as $doc)
                            <tr>
                                <td class="py-3 font-bold text-slate-900 dark:text-white">{{ $doc->title }}</td>
                                <td class="py-3">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-50 dark:bg-teal-950/50 text-teal-700 dark:text-teal-300">
                                        {{ $doc->category_name ?? 'Umum' }}
                                    </span>
                                </td>
                                <td class="py-3 text-slate-500 dark:text-slate-400">{{ $doc->tags ?: '-' }}</td>
                                <td class="py-3 text-right font-semibold text-slate-600 dark:text-slate-300">
                                    {{ $doc->document_date ? \Carbon\Carbon::parse($doc->document_date)->format('d M Y') : '-' }}
                                </td>
                            </tr>
                        @empty
                            {{-- Empty State: No Digital Documents Uploaded --}}
                            <tr>
                                <td colspan="4" class="py-6 text-center text-slate-400">Belum ada berkas digital yang diunggah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right Column (1/3 width): Recent Incoming & Outgoing Correspondence Feed --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Agenda Surat Terbaru</h3>
                <a href="{{ route('arsip.outgoing.index') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                    Surat Keluar
                </a>
            </div>

            <div class="space-y-2.5">
                {{-- Incoming Mail Items --}}
                @foreach($recentIncoming ?? [] as $in)
                    <div class="p-3 rounded-xl transition-colors" :class="accentClasses[accentColor].softBtn">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider" :class="accentClasses[accentColor].textD">Surat Masuk</span>
                            <span class="text-[10px] font-mono text-slate-500">{{ $in->mail_number }}</span>
                        </div>
                        <p class="text-xs font-bold text-slate-900 dark:text-white mt-1 truncate">{{ $in->subject }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Dari: {{ $in->sender }}</p>
                    </div>
                @endforeach

                {{-- Outgoing Mail Items --}}
                @foreach($recentOutgoing ?? [] as $out)
                    <div class="p-3 rounded-xl bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/50">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Surat Keluar</span>
                            <span class="text-[10px] font-mono text-slate-500">{{ $out->mail_number }}</span>
                        </div>
                        <p class="text-xs font-bold text-slate-900 dark:text-white mt-1 truncate">{{ $out->subject }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Tujuan: {{ $out->recipient }}</p>
                    </div>
                @endforeach

                {{-- Empty State: No Incoming or Outgoing Mail Recorded --}}
                @if(count($recentIncoming ?? []) === 0 && count($recentOutgoing ?? []) === 0)
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada agenda persuratan tercatat.</p>
                @endif
            </div>
        </div>
    </div>
</div>

