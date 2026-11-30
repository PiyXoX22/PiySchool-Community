{{-- 
    View: app\Modules\Academic\Views\grades\report_cards.blade.php
    Purpose: E-Rapor page: staff pick a class and print report cards; students and parents only see their own report card (isPortalView).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')
<div class="p-4 sm:p-6 lg:p-8 space-y-6">

    {{-- Top Row: Page Title + Breadcrumb --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Cetak E-Rapor Siswa</h1>

        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            @if(empty($isPortalView))
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                <a href="{{ route('grades.index') }}" class="hover:text-primary transition-colors">Nilai Rapor</a>
            @endif
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Cetak E-Rapor PDF</span>
        </div>
    </div>

    {{-- Card Header Banner --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200 shadow-sm"
                :class="accentClasses[accentColor].activeBg">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                    Cetak Rapor Digital Siswa
                </h2>
                <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Penerbitan buku laporan hasil capaian belajar format resmi instansi.
                </p>
            </div>
        </div>

        @if(empty($isPortalView))
            <div class="flex items-center gap-2">
                <a href="{{ route('grades.index') }}"
                    class="flex items-center justify-center gap-2 px-3.5 h-10 rounded-xl text-xs font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/></svg>
                    <span>Input Nilai Rapor</span>
                </a>
            </div>
        @endif
    </div>

    {{-- Filter Kriteria Kelas & Periode Rapor --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm">
        {{-- Form: submits the entered data to the controller route in the action attribute. --}}
        <form method="GET" action="{{ route('grades.report-cards') }}" class="grid grid-cols-1 sm:grid-cols-2 {{ empty($isPortalView) ? 'md:grid-cols-4' : 'md:grid-cols-3' }} gap-4 items-end">
            @if(empty($isPortalView))
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 uppercase tracking-wider">
                        Pilih Kelas *
                    </label>
                    <select name="classroom_id" required
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        @foreach($classrooms as $c)
                            <option value="{{ $c->id }}" @selected($selectedClassroomId == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 uppercase tracking-wider">
                    Tahun Akademik
                </label>
                <select name="academic_year_id"
                    class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay->id }}" @selected($selectedYearId == $ay->id)>{{ $ay->year ?? $ay->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 uppercase tracking-wider">
                    Semester
                </label>
                <select name="semester_id"
                    class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    @foreach($semesters as $s)
                        <option value="{{ $s->id }}" @selected($selectedSemesterId == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <button type="submit"
                    class="w-full py-2.5 px-4 rounded-xl text-white font-bold text-xs shadow-sm hover:scale-[1.02] active:scale-[0.98] transition-all flex items-center justify-center gap-1.5" :class="accentClasses[accentColor].bg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>{{ empty($isPortalView) ? 'Tampilkan Siswa' : 'Terapkan Periode' }}</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Siswa & Aksi Cetak Rapor --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-sm text-slate-900 dark:text-white">
                    Daftar Peserta Didik Siap Cetak
                </h3>
                <p class="text-xs text-slate-400 mt-0.5">
                    Klik tombol pratinjau atau unduh untuk menerbitkan lembar E-Rapor PDF resmi siswa.
                </p>
            </div>
            <span class="text-xs font-bold text-slate-500">
                Total: {{ $students->count() }} Siswa
            </span>
        </div>

        @if($students->isEmpty())
            <div class="py-16 text-center text-slate-400">
                <div class="flex justify-center mb-2 text-slate-400"><x-heroicon-o-document-text class="w-10 h-10" /></div>
                <p class="text-xs font-bold">Tidak ada siswa ditemukan pada kelas ini.</p>
                <p class="text-[11px] mt-1 text-slate-500">Silakan pilih kelas lain atau tambahkan siswa baru ke dalam kelas.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                {{-- Data table: one row is rendered for each record. --}}
                <table class="w-full text-left text-xs border-collapse">
                    {{-- Table header: column titles. --}}
                    <thead>
                        <tr class="bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-200/80 dark:border-slate-800 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px]">
                            <th class="p-4 pl-6">No</th>
                            <th class="p-4">NIS / NISN</th>
                            <th class="p-4">Nama Lengkap Siswa</th>
                            <th class="p-4">Kelas</th>
                            <th class="p-4">Jenis Kelamin</th>
                            <th class="p-4 pr-6 text-right">Aksi Cetak E-Rapor</th>
                        </tr>
                    </thead>
                    {{-- Table body: rows are generated from the collection passed by the controller. --}}
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                        @foreach($students as $index => $stu)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition">
                                <td class="p-4 pl-6 font-bold text-slate-400">{{ $index + 1 }}</td>
                                <td class="p-4 font-mono font-bold text-slate-900 dark:text-white">
                                    {{ $stu->nis ?? '-' }}
                                    @if($stu->nisn)
                                        <span class="block text-[10px] text-slate-400 font-normal">NISN: {{ $stu->nisn }}</span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    <div class="font-bold text-slate-900 dark:text-white text-xs">
                                        {{ $stu->user->name ?? 'Siswa' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $stu->user->email ?? '-' }}
                                    </div>
                                </td>
                                <td class="p-4 font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $stu->classroom->name ?? '-' }}
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold {{ ($stu->gender == 'L' || $stu->gender == 'male') ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400' : 'bg-pink-50 text-pink-700 dark:bg-pink-950/40 dark:text-pink-400' }}">
                                        {{ ($stu->gender == 'L' || $stu->gender == 'male') ? 'Laki-laki' : 'Perempuan' }}
                                    </span>
                                </td>
                                <td class="p-4 pr-6 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        {{-- Preview PDF --}}
                                        <a href="{{ route('grades.report-card.print', ['student' => $stu->id, 'academic_year_id' => $selectedYearId, 'semester_id' => $selectedSemesterId]) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition shadow-xs active:scale-95">
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Rapor</span>
                                        </a>

                                        {{-- Download PDF --}}
                                        <a href="{{ route('grades.report-card.print', ['student' => $stu->id, 'academic_year_id' => $selectedYearId, 'semester_id' => $selectedSemesterId, 'download' => 1]) }}"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-white text-xs font-bold transition shadow-sm hover:scale-[1.02] active:scale-[0.98]" :class="accentClasses[accentColor].bg" data-queue-export="true" data-export-title="E-Rapor Digital Siswa">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Download PDF</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection
