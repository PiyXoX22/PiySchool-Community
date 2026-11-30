{{-- 
    View: app\Modules\Academic\Views\grades\manage.blade.php
    Purpose: Grade entry sheet: teachers input knowledge/skill scores per student, with KKM auto-fill and auto-generated report descriptions.
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Header Atas (Judul Utama & Breadcrumb) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Lembar Penilaian
                    Rapor</h1>
            </div>

            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('grades.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Nilai Rapor
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Lembar Penilaian
                </span>
            </div>
        </div>


        {{-- Info Panel Kriteria --}}
        <div class="rounded-2xl p-6 text-white mb-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4"
            :class="'bg-gradient-to-r ' + accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
            <div>
                <h2 class="text-lg font-bold mb-1">Mata Pelajaran: {{ $subject->name }}</h2>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs opacity-90 font-medium">
                    <span>Kelas: {{ $classroom->name }}</span>
                    <span>T.A: {{ $academicYear->name }}</span>
                    <span>Semester: {{ $semester->name }}</span>
                </div>
            </div>
            <a href="{{ route('grades.index') }}"
                class="px-4 py-2 bg-white/20 hover:bg-white/30 text-white text-xs font-semibold rounded-xl transition">
                Ganti Kriteria
            </a>
        </div>

        {{-- Form Penilaian --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form action="{{ route('grades.store') }}" method="POST" id="grades-manage-form">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $classroom->id }}">
                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                <input type="hidden" name="academic_year_id" value="{{ $academicYear->id }}">
                <input type="hidden" name="semester_id" value="{{ $semester->id }}">

                {{-- Toolbar Cepat e-Rapor (Isi KKM, Auto-Deskripsi) --}}
                @if($students->isNotEmpty())
                    <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex items-center rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 overflow-hidden shadow-sm">
                                <span class="px-2.5 text-[11px] font-bold text-slate-500">KKM</span>
                                <input type="number" id="grade-kkm-val" value="78" min="0" max="100"
                                    class="w-12 py-1.5 text-center text-xs font-bold bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 border-x border-slate-200 dark:border-slate-700 focus:outline-none">
                                <button type="button" onclick="window.fillEmptyWithKkm && window.fillEmptyWithKkm()"
                                    class="px-3 py-1.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition">
                                    Isi ke Kosong
                                </button>
                            </div>

                            <button type="button" onclick="window.autoGenerateGradeNotes && window.autoGenerateGradeNotes()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-sm transition active:scale-95">
                                <x-heroicon-o-sparkles class="w-3.5 h-3.5" />
                                <span>Auto-Generate Deskripsi Rapor</span>
                            </button>
                        </div>
                        <span id="grade-helper-toast" class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400"></span>
                    </div>
                @endif

                {{-- Table --}}
                <div class="overflow-x-auto">
                    {{-- Data table: one row is rendered for each record. --}}
                    <table class="w-full text-left border-collapse">
                        {{-- Table header: column titles. --}}
                        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th
                                    class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">
                                    No
                                </th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">
                                    Siswa
                                </th>
                                <th
                                    class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28">
                                    N. Pengetahuan (KI-3)
                                </th>
                                <th
                                    class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28">
                                    N. Keterampilan (KI-4)
                                </th>
                                <th
                                    class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-20">
                                    Akhir
                                </th>
                                <th
                                    class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-16">
                                    Predikat
                                </th>
                                <th
                                    class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                    Catatan Perkembangan (Deskripsi)
                                </th>
                            </tr>
                        </thead>

                        {{-- Table body: rows are generated from the collection passed by the controller. --}}
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                            @forelse($students as $student)
                                @php
                                    $g = $grades->get($student->id);
                                @endphp
                                <tr class="grade-row hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150"
                                    data-student-id="{{ $student->id }}"
                                    data-student-name="{{ $student->user->name ?? 'Siswa' }}">
                                    <td class="px-5 py-4 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $student->user->name ?? '-' }}
                                        </div>
                                        <div class="text-[10px] text-slate-400 dark:text-slate-500 font-mono flex items-center gap-2">
                                            <span>NIS: {{ $student->nis ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <input type="number" step="0.01" min="0" max="100"
                                            name="grades[{{ $student->id }}][score_knowledge]"
                                            value="{{ old("grades.{$student->id}.score_knowledge", $g ? $g->score_knowledge : '') }}"
                                            placeholder="KI-3"
                                            oninput="window.recalcGradeRow && window.recalcGradeRow(this.closest('tr'))"
                                            class="grade-ki3 w-20 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center rounded-lg py-1.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2"
                                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <input type="number" step="0.01" min="0" max="100"
                                            name="grades[{{ $student->id }}][score_skill]"
                                            value="{{ old("grades.{$student->id}.score_skill", $g ? $g->score_skill : '') }}"
                                            placeholder="KI-4"
                                            oninput="window.recalcGradeRow && window.recalcGradeRow(this.closest('tr'))"
                                            class="grade-ki4 w-20 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center rounded-lg py-1.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2"
                                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                                    </td>
                                    <td class="grade-final px-5 py-4 text-center text-xs font-bold font-mono"
                                        :class="accentClasses[accentColor].text">
                                        {{ $g ? number_format($g->final_score, 2) : '--' }}
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="grade-pred inline-flex items-center justify-center w-6 h-6 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-800 dark:text-slate-200">
                                            {{ ($g && $g->predicate) ? $g->predicate : '--' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <input type="text" name="grades[{{ $student->id }}][notes]"
                                            value="{{ old("grades.{$student->id}.notes", $g ? $g->notes : '') }}"
                                            placeholder="Masukkan deskripsi capaian kompetensi..."
                                            class="grade-notes w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg px-3 py-1.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2"
                                            :class="accentClasses[accentColor].focus + ' ' + accentClasses[accentColor].border">
                                    </td>
                                </tr>
                            {{-- Empty state: shown when there are no records to display. --}}
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                                        Tidak ada siswa di kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($students->isNotEmpty())
                    <div
                        class="p-5 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3 bg-slate-50/50 dark:bg-slate-800/10">
                        <a href="{{ route('grades.index') }}"
                            class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                            Batal
                        </a>
                        <button type="submit"
                            class="px-5 py-2 text-white text-xs font-semibold rounded-xl shadow-md hover:shadow-lg transition"
                            :class="accentClasses[accentColor].bg">
                            Simpan Semua Nilai Rapor
                        </button>
                    </div>
                @endif
            </form>
        </div>

    </div>

    <script>
        (function () {
            const subjectName = @json($subject->name ?? 'Mata Pelajaran');
            const showToast = function (msg) {
                const el = document.getElementById('grade-helper-toast');
                if (!el) return;
                el.textContent = msg;
                clearTimeout(window.__gradeToastTimer);
                window.__gradeToastTimer = setTimeout(function () { el.textContent = ''; }, 4500);
            };

            const computePred = function (score) {
                if (score >= 90) return 'A';
                if (score >= 80) return 'B';
                if (score >= 70) return 'C';
                return 'D';
            };

            // Global helper exposed on window: recalcGradeRow.
            window.recalcGradeRow = function (row) {
                if (!row) return null;
                const ki3El = row.querySelector('.grade-ki3');
                const ki4El = row.querySelector('.grade-ki4');
                const finalEl = row.querySelector('.grade-final');
                const predEl = row.querySelector('.grade-pred');
                const v3 = ki3El && ki3El.value !== '' ? parseFloat(ki3El.value) : null;
                const v4 = ki4El && ki4El.value !== '' ? parseFloat(ki4El.value) : null;

                let finalScore = null;
                if (v3 !== null && v4 !== null) finalScore = (v3 + v4) / 2;
                else if (v3 !== null) finalScore = v3;
                else if (v4 !== null) finalScore = v4;

                if (finalScore === null || isNaN(finalScore)) {
                    if (finalEl) finalEl.textContent = '--';
                    if (predEl) predEl.textContent = '--';
                    return null;
                }
                const pred = computePred(finalScore);
                if (finalEl) finalEl.textContent = finalScore.toFixed(2);
                if (predEl) predEl.textContent = pred;
                return { finalScore: finalScore, predicate: pred };
            };

            // Global helper exposed on window: fillEmptyWithKkm.
            window.fillEmptyWithKkm = function () {
                const kkmInput = document.getElementById('grade-kkm-val');
                const kkm = Math.min(100, Math.max(0, parseFloat(kkmInput ? kkmInput.value : '78') || 78));
                let filled = 0;
                document.querySelectorAll('#grades-manage-form tr.grade-row').forEach(function (row) {
                    const ki3El = row.querySelector('.grade-ki3');
                    const ki4El = row.querySelector('.grade-ki4');
                    let touched = false;
                    if (ki3El && ki3El.value === '') { ki3El.value = kkm; touched = true; }
                    if (ki4El && ki4El.value === '') { ki4El.value = kkm; touched = true; }
                    if (touched) {
                        window.recalcGradeRow(row);
                        filled++;
                    }
                });
                showToast(filled > 0
                    ? ('Nilai KKM (' + kkm + ') diisikan ke ' + filled + ' baris kosong.')
                    : 'Semua kolom nilai siswa sudah terisi.');
            };

            // Global helper exposed on window: autoGenerateGradeNotes.
            window.autoGenerateGradeNotes = function () {
                let generated = 0;
                document.querySelectorAll('#grades-manage-form tr.grade-row').forEach(function (row) {
                    const res = window.recalcGradeRow(row);
                    const notesEl = row.querySelector('.grade-notes');
                    if (!res || !notesEl) return;
                    if (notesEl.value.trim() !== '') return;

                    let desc = '';
                    if (res.predicate === 'A') {
                        desc = 'Menunjukkan penguasaan sangat baik pada seluruh kompetensi dasar ' + subjectName + ' serta aktif dalam pembelajaran.';
                    } else if (res.predicate === 'B') {
                        desc = 'Menunjukkan penguasaan baik pada materi inti ' + subjectName + ' dan mampu menyelesaikan tugas dengan konsisten.';
                    } else if (res.predicate === 'C') {
                        desc = 'Menunjukkan penguasaan cukup pada kompetensi ' + subjectName + ', perlu latihan lanjutan agar hasil lebih optimal.';
                    } else {
                        desc = 'Memerlukan bimbingan dan pendampingan khusus untuk menuntaskan kompetensi dasar ' + subjectName + '.';
                    }
                    notesEl.value = desc;
                    generated++;
                });
                showToast(generated > 0
                    ? ('Berhasil membuat deskripsi rapor otomatis untuk ' + generated + ' siswa.')
                    : 'Pastikan nilai KI-3/KI-4 terisi atau kosongkan kolom catatan yang ingin dibuat ulang.');
            };
        })();
    </script>

@endsection