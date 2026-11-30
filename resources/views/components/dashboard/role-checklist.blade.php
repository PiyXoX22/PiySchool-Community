{{--
    Component: Role Readiness Checklist (components/dashboard/role-checklist.blade.php)
    Purpose: Displays an interactive, collapsible onboarding/readiness checklist and quick-action bar tailored to the logged-in user's role.
    Props & Key Variables:
      - $checklist: Associative array containing 'title', 'subtitle', 'items', 'quick_actions', 'quick_title', 'quick_subtitle', and 'show_quick_setup'.
      - $items: Checklist task items with 'label', 'route', and 'done' boolean flags.
      - $totalCount / $doneCount / $progressPct: Computed completion metrics for the progress bar.
      - $showQuickSetupForm: When true, renders the 1-click academic year/semester/classroom generator for principals.
    Main User Actions:
      - Expand or collapse the checklist guide via Alpine.js (`showGuide`).
      - Click any checklist step card to jump directly to the relevant module.
      - Submit the 1-click quick setup form (or click a quick action shortcut button).
--}}
@props(['checklist' => null])

@if(!empty($checklist) && !empty($checklist['items']))
    @php
        // Compute checklist completion counts and overall progress percentage
        $items = $checklist['items'] ?? [];
        $totalCount = count($items);
        $doneCount = collect($items)->where('done', true)->count();
        $progressPct = $totalCount > 0 ? (int) round(($doneCount / $totalCount) * 100) : 0;
        $quickActions = $checklist['quick_actions'] ?? [];
        $showQuickSetupForm = !empty($checklist['show_quick_setup']);
    @endphp

    {{-- Collapsible Role Readiness Card (Alpine.js state controls guide visibility) --}}
    <div x-data="{ showGuide: true }"
        class="bg-gradient-to-br from-indigo-50/90 via-white to-blue-50/50 dark:from-indigo-950/30 dark:via-slate-900 dark:to-slate-900 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-5 shadow-sm space-y-4">
        {{-- Card Header: Checklist Title, Completion Summary & Guide Toggle Button --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                        {{ $checklist['title'] ?? 'Checklist Kesiapan Kerja' }} ({{ $doneCount }}/{{ $totalCount }} Selesai &mdash; {{ $progressPct }}%)
                    </h3>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                    {{ $checklist['subtitle'] ?? 'Selesaikan langkah utama peran Anda agar operasional sekolah berjalan tertib dan optimal.' }}
                </p>
            </div>
            <button type="button" @click="showGuide = !showGuide"
                class="btn-accent-soft px-3.5 py-2 rounded-xl text-xs font-bold self-start md:self-auto cursor-pointer"
                :class="accentClasses[accentColor].softBtn">
                <span x-text="showGuide ? 'Sembunyikan Panduan' : 'Tampilkan Panduan'"></span>
            </button>
        </div>

        {{-- Overall Completion Progress Bar --}}
        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
            <div class="h-full rounded-full transition-all duration-500" :class="accentClasses[accentColor].bg"
                style="width: {{ $progressPct }}%"></div>
        </div>

        {{-- Collapsible Checklist Items & Quick Setup / Quick Actions Container --}}
        <div x-show="showGuide" x-transition class="space-y-4">
            {{-- Checklist Step Cards Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                @foreach($items as $item)
                    <a href="{{ $item['route'] }}"
                        class="p-3 rounded-xl border text-xs font-bold flex items-center gap-2.5 transition {{ !empty($item['done']) ? 'bg-emerald-50/80 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-indigo-400' }}">
                        <span
                            class="w-5 h-5 rounded-full flex items-center justify-center shrink-0 text-[10px] {{ !empty($item['done']) ? 'bg-emerald-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-400' }}">
                            @if(!empty($item['done']))
                                <i class="fa-solid fa-check"></i>
                            @else
                                <i class="fa-solid fa-circle text-[6px]"></i>
                            @endif
                        </span>
                        <span class="leading-tight">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>

            {{-- Conditional Footer: Either 1-Click Academic Year Quick Setup Form OR Role Quick Action Links --}}
            @if($showQuickSetupForm)
                {{-- 1-Click Academic Year, Semester & Default Classroom Setup Form --}}
                <form action="{{ route('kepsek.quick-setup') }}" method="POST"
                    class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200/80 dark:border-indigo-900/60 flex flex-col lg:flex-row lg:items-end gap-3">
                    @csrf
                    <div class="flex-1">
                        <span class="text-xs font-extrabold block" :class="accentClasses[accentColor].text">
                            <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> 1-Klik Setup Awal Tahun Ajaran, Semester &amp; Kelas Standar
                        </span>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Otomatis membuat Tahun Ajaran aktif, Semester Ganjil/Genap, Jurusan, &amp; Rombel awal tanpa duplikat.
                        </p>
                    </div>
                    <div class="flex flex-wrap sm:flex-nowrap items-end gap-2">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Jenjang</label>
                            <select name="school_level"
                                class="px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-100">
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
                                class="w-32 px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-mono font-bold text-slate-800 dark:text-slate-100">
                        </div>
                        <button type="submit"
                            class="btn-accent px-4 py-2 rounded-xl text-white text-xs font-extrabold shadow-sm transition whitespace-nowrap cursor-pointer"
                            :class="accentClasses[accentColor].bg">
                            Buat Otomatis Sekarang
                        </button>
                    </div>
                </form>
            @elseif(!empty($quickActions))
                {{-- 1-Click Role Quick Actions Bar --}}
                <div
                    class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200/80 dark:border-indigo-900/60 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-extrabold block" :class="accentClasses[accentColor].text">
                            <i class="fa-solid fa-bolt mr-1"></i> {{ $checklist['quick_title'] ?? 'Aksi Cepat 1-Klik' }}
                        </span>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $checklist['quick_subtitle'] ?? 'Langsung lompat ke fitur utama harian peran Anda tanpa mencari menu.' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach($quickActions as $qaIdx => $qa)
                            <a href="{{ $qa['route'] }}"
                                class="{{ $qaIdx === 0 ? 'btn-accent text-white shadow-sm' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700' }} px-3.5 py-2 rounded-xl text-xs font-extrabold transition whitespace-nowrap"
                                @if($qaIdx === 0) :class="accentClasses[accentColor].bg" @endif>
                                {{ $qa['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif

