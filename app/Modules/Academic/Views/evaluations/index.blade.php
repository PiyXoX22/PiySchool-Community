{{--
    Teacher Evaluations Index View (Admin / Principal Management)
    Purpose: Lists all teacher performance evaluation records with search, category filtering, star ratings, follow-up action plans, and read-acknowledgement status.
    Key variables:
      - $evaluations: Paginated collection of TeacherEvaluation models (with teacher.user, title, notes, evaluation_type, rating, action_plan, status, acknowledged_at).
    Main user actions:
      - Filter evaluations by teacher name/title or evaluation category (`kinerja_buruk`, `pembinaan`, `teguran`, `evaluasi_rutin`, `apresiasi`).
      - Export the evaluations recap to PDF or navigate to create a new evaluation note (`teacher-evaluations.create`).
--}}
@extends('layouts.app')
@section('title', 'Evaluasi Kinerja Guru')

@section('content')
<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto transition-colors duration-300 font-sans">

    {{-- Top Page Header (Title & Right-Aligned Breadcrumb) --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Evaluasi Guru</h1>
        </div>

        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Evaluasi Guru</span>
        </div>
    </div>

    {{-- Banner Card Header with Export PDF & Create Buttons --}}
    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700/60 rounded-2xl shadow-sm mb-6 overflow-hidden">
        <div class="p-5 border-b border-slate-200 dark:border-slate-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-all duration-300"
                     :class="accentClasses[accentColor].activeBg">
                    <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-800 dark:text-white">Evaluasi &amp; Catatan Kinerja Guru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kelola catatan pembinaan, evaluasi kinerja, dan apresiasi profesional guru.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ url('/export/pdf/universal?model=TeacherEvaluation') }}"
                    data-queue-export="true"
                    data-export-title="Rekapitulasi Evaluasi Kinerja Guru"
                    class="flex items-center justify-center gap-2 px-3.5 h-10 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Unduh PDF</span>
                </a>
                <a href="{{ route('teacher-evaluations.create') }}"
                    class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-xs sm:text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                    :class="accentClasses[accentColor].bg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Beri Catatan Evaluasi</span>
                </a>
            </div>
        </div>
    </div>


    {{-- Evaluations History Card: Filter Bar & Data Table --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
        {{-- Search & Category Filter Form --}}
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Riwayat Catatan Evaluasi & Pembinaan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Seluruh catatan pembinaan yang telah dikirimkan kepada para guru.</p>
            </div>

            <form method="GET" action="{{ route('teacher-evaluations.index') }}" class="flex items-center gap-2 flex-wrap">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari guru / judul..."
                    class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 w-36">
                <select name="type" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 text-xs bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                    <option value="">Semua Tipe</option>
                    <option value="kinerja_buruk" {{ request('type') == 'kinerja_buruk' ? 'selected' : '' }}>Kinerja Buruk</option>
                    <option value="pembinaan" {{ request('type') == 'pembinaan' ? 'selected' : '' }}>Pembinaan</option>
                    <option value="teguran" {{ request('type') == 'teguran' ? 'selected' : '' }}>Teguran</option>
                    <option value="evaluasi_rutin" {{ request('type') == 'evaluasi_rutin' ? 'selected' : '' }}>Evaluasi Rutin</option>
                    <option value="apresiasi" {{ request('type') == 'apresiasi' ? 'selected' : '' }}>Apresiasi</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                    Filter
                </button>
            </form>
        </div>

        {{-- Evaluation Records Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider bg-slate-50/50 dark:bg-slate-800/30">
                        <th class="px-5 py-3">Guru & NIP</th>
                        <th class="px-5 py-3">Topik Catatan Evaluasi</th>
                        <th class="px-5 py-3 text-center">Tipe / Kategori</th>
                        <th class="px-5 py-3 text-center">Rating</th>
                        <th class="px-5 py-3">Arahan / Tindak Lanjut</th>
                        <th class="px-5 py-3 text-center">Status Baca</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    @forelse($evaluations as $item)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="px-5 py-3.5">
                                <span class="font-bold text-slate-800 dark:text-slate-200 block">
                                    {{ $item->teacher?->user?->name ?? 'Guru' }}
                                </span>
                                <span class="text-[11px] font-mono text-slate-400">NIP: {{ $item->teacher?->nip ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-3.5 max-w-sm">
                                <span class="font-semibold text-slate-900 dark:text-slate-100 block">{{ $item->title }}</span>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 mt-0.5">{{ $item->notes }}</p>
                                <span class="text-[10px] text-slate-400 mt-1 block">Diberikan: {{ $item->created_at->format('d/m/Y H:i') }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($item->evaluation_type === 'kinerja_buruk')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-400 border border-red-200 dark:border-red-900">
                                        <span class="inline-flex items-center gap-1"><x-heroicon-o-exclamation-triangle class="w-3.5 h-3.5" /> Kinerja Buruk</span>
                                    </span>
                                @elseif($item->evaluation_type === 'teguran')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400 border border-amber-200 dark:border-amber-900">
                                        Teguran
                                    </span>
                                @elseif($item->evaluation_type === 'pembinaan')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-400 border border-blue-200 dark:border-blue-900">
                                        Pembinaan
                                    </span>
                                @elseif($item->evaluation_type === 'apresiasi')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                                        <span class="inline-flex items-center gap-1"><x-heroicon-o-star class="w-3.5 h-3.5" /> Apresiasi</span>
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        Evaluasi Rutin
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center font-bold text-amber-500">
                                @if($item->rating)
                                    <div class="inline-flex items-center justify-center gap-0.5">@for($i = 1; $i <= 5; $i++)<x-heroicon-s-star class="w-3.5 h-3.5 {{ $i <= $item->rating ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600' }}" />@endfor</div>
                                    <span class="block text-[10px] text-slate-400 font-normal">({{ $item->rating }}/5)</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-400 max-w-xs">
                                {{ $item->action_plan ?: 'Tidak ada tindak lanjut khusus.' }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($item->status === 'acknowledged')
                                    <span class="inline-flex items-center gap-1 text-[11px] text-emerald-600 font-semibold" title="Dibaca pada {{ $item->acknowledged_at?->format('d/m/Y H:i') }}">
                                        <span class="inline-flex items-center gap-1"><x-heroicon-o-check class="w-3.5 h-3.5" /> Telah Dibaca</span>
                                    </span>
                                @else
                                    <span class="text-[11px] text-slate-400">Belum dibaca</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        {{-- Empty State Row --}}
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                Belum ada catatan evaluasi kinerja yang dibuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Links --}}
        @if($evaluations->hasPages())
            <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                {{ $evaluations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
