{{--
    Teacher Evaluation Portal View
    Purpose: Allows the logged-in teacher to read performance evaluation notes, feedback, warnings, and action plans sent by the principal.
    Key variables:
      - $evaluations: Collection or paginator of TeacherEvaluation models belonging to the current teacher.
    Main user actions:
      - Review evaluation categories, star ratings, detailed feedback, and required follow-up instructions.
      - Mark unread evaluation notes as read/acknowledged via `teacher-evaluations.acknowledge`.
--}}
@extends('layouts.app')
@section('title', 'Catatan Evaluasi Kinerja Saya')

@section('content')
<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-5xl mx-auto transition-colors duration-300 font-sans">

    {{-- Top Page Header (Title & Right-Aligned Breadcrumb) --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Evaluasi Kinerja Saya</h1>
        </div>

        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Catatan Evaluasi</span>
        </div>
    </div>

    {{-- Banner Header Card --}}
    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700/60 rounded-2xl shadow-sm mb-6 overflow-hidden">
        <div class="p-5 border-b border-slate-200 dark:border-slate-700/60 flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-all duration-300"
                 :class="accentClasses[accentColor].activeBg">
                <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-slate-800 dark:text-white">Catatan Evaluasi &amp; Pembinaan Kinerja</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Umpan balik langsung, evaluasi kinerja, arahan disiplin, dan tindak lanjut dari Kepala Sekolah.</p>
            </div>
        </div>
    </div>


    {{-- Teacher Evaluation Cards List --}}
    <div class="space-y-4">
        @forelse($evaluations as $item)
            @php
                // Highlight critical evaluations (poor performance or disciplinary warnings) with a red card border
                $isBuruk = in_array($item->evaluation_type, ['kinerja_buruk', 'teguran']);
                $badgeBorder = $isBuruk ? 'border-red-200 dark:border-red-900 bg-red-50/50 dark:bg-red-950/20' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900';
            @endphp
            <div class="rounded-2xl border {{ $badgeBorder }} p-6 shadow-sm transition">
                {{-- Card Meta Header: Evaluation Type Badge, Star Rating & Evaluator Timestamp --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-3">
                        @if($item->evaluation_type === 'kinerja_buruk')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700 dark:bg-red-900/60 dark:text-red-300">
                                <span class="inline-flex items-center gap-1.5"><x-heroicon-o-exclamation-triangle class="w-4 h-4" /> Evaluasi Kinerja Buruk</span>
                            </span>
                        @elseif($item->evaluation_type === 'teguran')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300">
                                Teguran Kedisiplinan
                            </span>
                        @elseif($item->evaluation_type === 'apresiasi')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">
                                <span class="inline-flex items-center gap-1.5"><x-heroicon-o-star class="w-4 h-4" /> Apresiasi Baik</span>
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 dark:bg-blue-900/60 dark:text-blue-300">
                                Pembinaan Berkala
                            </span>
                        @endif

                        @if($item->rating)
                            <span class="text-amber-500 font-bold text-sm">
                                <span class="inline-flex items-center gap-0.5">@for($i = 1; $i <= 5; $i++)<x-heroicon-s-star class="w-4 h-4 {{ $i <= $item->rating ? 'text-amber-500' : 'text-slate-300 dark:text-slate-600' }}" />@endfor</span>
                            </span>
                        @endif
                    </div>

                    <span class="text-xs text-slate-400 font-medium">
                        Diterbitkan oleh: <strong class="text-slate-700 dark:text-slate-300">{{ $item->evaluator?->name ?? 'Kepala Sekolah' }}</strong> • {{ $item->created_at->format('d M Y, H:i') }}
                    </span>
                </div>

                {{-- Evaluation Title & Main Feedback Notes --}}
                <h2 class="text-lg font-bold text-slate-900 dark:text-white mb-2">
                    {{ $item->title }}
                </h2>

                <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700/60 text-xs sm:text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed mb-4">
                    {{ $item->notes }}
                </div>

                {{-- Optional Follow-Up Action Plan Box --}}
                @if($item->action_plan)
                    <div class="mb-4 p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/50">
                        <span class="text-[11px] font-bold text-amber-900 dark:text-amber-400 uppercase tracking-wider block mb-1">
                            <span class="inline-flex items-center gap-1.5"><x-heroicon-o-clipboard-document-check class="w-4 h-4" /> Tindak Lanjut / Arahan yang Wajib Dijalankan:</span>
                        </span>
                        <p class="text-xs text-amber-800 dark:text-amber-300">
                            {{ $item->action_plan }}
                        </p>
                    </div>
                @endif

                {{-- Card Footer: Academic Period & Acknowledgement Action --}}
                <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800">
                    <span class="text-xs text-slate-400">
                        Periode: Tahun {{ $item->academic_year }} (Semester {{ $item->semester }})
                    </span>

                    @if($item->status === 'acknowledged')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-900">
                            <x-heroicon-o-check class="w-4 h-4 shrink-0" /> Sudah Anda Konfirmasi pada {{ $item->acknowledged_at?->format('d/m/Y H:i') }}
                        </span>
                    @else
                        <form action="{{ route('teacher-evaluations.acknowledge', $item->uuid) }}" method="POST">
                            @csrf
                            <button type="submit" onclick="return confirm('Konfirmasi bahwa Anda telah membaca dan memahami arahan evaluasi ini?')" class="px-4 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-2 text-white hover:-translate-y-0.5 active:translate-y-0 shadow-sm" :class="accentClasses[accentColor].solidBtn">
                                Tandai Telah Saya Baca & Pahami
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            {{-- Empty State Card --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 p-12 text-center text-slate-400">
                <div class="flex justify-center mb-2 text-emerald-500"><x-heroicon-o-sparkles class="w-9 h-9" /></div>
                <p class="font-semibold text-slate-700 dark:text-slate-300">Belum ada catatan evaluasi khusus untuk Anda.</p>
                <p class="text-xs text-slate-400 mt-1">Pertahankan kinerja dan dedikasi mengajar Anda secara optimal.</p>
            </div>
        @endforelse

        {{-- Pagination Links --}}
        @if(isset($evaluations) && method_exists($evaluations, 'hasPages') && $evaluations->hasPages())
            <div class="p-4">
                {{ $evaluations->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
