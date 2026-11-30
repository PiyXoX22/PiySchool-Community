{{--
    Create Teacher Evaluation View
    Purpose: Allows principals or authorized evaluators to submit a new performance evaluation, coaching note, warning, or appreciation for a teacher.
    Key variables:
      - $teachers: Collection of Teacher models (with related $tch->user->name and $tch->nip) available for selection.
    Main user actions:
      - Select a target teacher, evaluation type, star rating (1-5), academic year, and semester.
      - Enter evaluation title, detailed notes, and optional required action plan, then submit to `teacher-evaluations.store`.
      - Cancel and return to `teacher-evaluations.index`.
--}}
@extends('layouts.app')

@section('title', 'Beri Catatan Evaluasi Kinerja Guru')

@section('content')
<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-4xl mx-auto transition-colors duration-300 font-sans">
    {{-- Page Header & Breadcrumb Navigation --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                Beri Catatan Evaluasi Kinerja Guru
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Terbitkan catatan pembinaan, evaluasi kinerja, atau apresiasi langsung kepada dewan guru.
            </p>
        </div>
        <div class="flex items-center gap-1.5 text-xs font-medium text-slate-400 dark:text-slate-500">
            <a href="{{ route('dashboard') }}" class="transition" :class="accentClasses[accentColor].hoverText">Dashboard</a>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
            <a href="{{ route('teacher-evaluations.index') }}" class="transition" :class="accentClasses[accentColor].hoverText">Evaluasi Guru</a>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Beri Catatan Baru</span>
        </div>
    </div>

    {{-- Evaluation Creation Form Card --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 p-6 sm:p-8 transition-colors duration-300">
        <form action="{{ route('teacher-evaluations.store') }}" method="POST" class="space-y-6">
            @csrf

            {{-- Target Teacher Selection Dropdown --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    Pilih Guru yang Dievaluasi <span class="text-red-500">*</span>
                </label>
                <select name="teacher_id" required class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">-- Pilih Nama Guru --</option>
                    @foreach($teachers as $tch)
                        <option value="{{ $tch->id }}" {{ old('teacher_id') == $tch->id ? 'selected' : '' }}>
                            {{ $tch->user?->name }} (NIP: {{ $tch->nip ?: '-' }})
                        </option>
                    @endforeach
                </select>
                @error('teacher_id')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Evaluation Type & Star Rating Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Jenis Evaluasi <span class="text-red-500">*</span>
                    </label>
                    <select name="evaluation_type" required class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="evaluasi_rutin" {{ old('evaluation_type') == 'evaluasi_rutin' ? 'selected' : '' }}>Evaluasi Rutin KBM</option>
                        <option value="pembinaan" {{ old('evaluation_type') == 'pembinaan' ? 'selected' : '' }}>Pembinaan Kedisiplinan</option>
                        <option value="teguran" {{ old('evaluation_type') == 'teguran' ? 'selected' : '' }}>Surat Teguran / Peringatan</option>
                        <option value="kinerja_buruk" {{ old('evaluation_type') == 'kinerja_buruk' ? 'selected' : '' }}>Kinerja Buruk (Evaluasi Keras)</option>
                        <option value="apresiasi" {{ old('evaluation_type') == 'apresiasi' ? 'selected' : '' }}>Apresiasi / Kinerja Baik</option>
                    </select>
                    @error('evaluation_type')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Rating Skor (1 - 5 Bintang)
                    </label>
                    <select name="rating" class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="1" {{ old('rating') == '1' ? 'selected' : '' }}>1 Bintang - Sangat Kurang / Buruk</option>
                        <option value="2" {{ old('rating') == '2' ? 'selected' : '' }}>2 Bintang - Kurang</option>
                        <option value="3" {{ old('rating', '3') == '3' ? 'selected' : '' }}>3 Bintang - Cukup</option>
                        <option value="4" {{ old('rating') == '4' ? 'selected' : '' }}>4 Bintang - Baik</option>
                        <option value="5" {{ old('rating') == '5' ? 'selected' : '' }}>5 Bintang - Sangat Baik</option>
                    </select>
                    @error('rating')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Academic Year & Semester Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Tahun Ajaran
                    </label>
                    <input type="text" name="academic_year" value="{{ old('academic_year', date('Y') . '/' . (date('Y') + 1)) }}" placeholder="Contoh: 2026/2027"
                        class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @error('academic_year')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Semester
                    </label>
                    <select name="semester" class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="Ganjil" {{ old('semester') == 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                        <option value="Genap" {{ old('semester') == 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                    </select>
                    @error('semester')
                        <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Evaluation Title / Subject --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    Judul / Pokok Catatan <span class="text-red-500">*</span>
                </label>
                <input type="text" name="title" value="{{ old('title') }}" required
                    placeholder="Contoh: Evaluasi Keterlambatan Masuk Kelas & Kerapian Perangkat Pembelajaran"
                    class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('title')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Principal's Detailed Evaluation Notes --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    Uraian Catatan Evaluasi Kepala Sekolah <span class="text-red-500">*</span>
                </label>
                <textarea name="notes" rows="4" required
                    placeholder="Tuliskan evaluasi mendalam, bukti kekurangan atau perilaku kinerja yang perlu dibenahi..."
                    class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Required Follow-Up / Action Plan --}}
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    Tindak Lanjut / Action Plan yang Wajib Dilakukan Guru
                </label>
                <textarea name="action_plan" rows="3"
                    placeholder="Contoh: Menyerahkan RPP revisi dalam 3 hari ke ruang Kepala Sekolah..."
                    class="w-full bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('action_plan') }}</textarea>
                @error('action_plan')
                    <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Form Action Buttons (Cancel & Submit) --}}
            <div class="flex items-center justify-end gap-3 pt-6 border-t border-slate-100 dark:border-slate-700">
                <a href="{{ route('teacher-evaluations.index') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-semibold transition">
                    Batal
                </a>
                <button type="submit"
                    class="px-6 py-2.5 rounded-xl text-xs font-bold text-white shadow-md hover:shadow-lg transition-all"
                    :class="accentClasses[accentColor].bg">
                    Kirim Catatan ke Guru
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

