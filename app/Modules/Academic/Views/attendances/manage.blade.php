{{--
    Classroom Attendance Management Page
    Purpose: Lets teachers/admins record daily student attendance for a specific classroom and date, or manage self-service attendance tokens per course.
    Key variables:
      - $classroom (Classroom model): Selected classroom (id, name).
      - $date (string, Y-m-d): Target attendance date selected via query string or default today.
      - $students (Collection): Students in the classroom (id, nis, user->name, user->phone, parent->phone).
      - $attendances (Collection): Existing Attendance records for $date keyed by student_id (status).
      - $classroomCourses (Collection, queried inline): Courses for this classroom with subject and activeAttendanceToken.
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - Switch the attendance date via GET form.
      - Open or close a student self-attendance token session per course, and copy a formatted WhatsApp message.
      - Mark all students as present in one click or select individual statuses (Hadir/Terlambat/Sakit/Izin/Alfa).
      - Contact a student's parent/guardian directly via WhatsApp.
      - Save manual attendance entries (POST route('attendances.store', $classroom->id)) or export PDF.
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Presensi Kelas {{ $classroom->name }}
                </h1>
            </div>

            {{-- Breadcrumb Trail --}}
            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-400 dark:text-slate-500">
                <a href="{{ route('dashboard') }}" class=" transition" :class="accentClasses[accentColor].hoverText">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('attendances.index') }}" class=" transition" :class="accentClasses[accentColor].hoverText">
                    Presensi Kelas
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    {{ $classroom->name }}
                </span>
            </div>
        </div>

        {{-- Top Action Bar: Back & Export PDF --}}
        <div class="flex flex-wrap items-center justify-end gap-2.5 mb-6">
            <a href="{{ route('attendances.index') }}"
                class="flex items-center justify-center gap-2 px-3.5 h-10 rounded-xl text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali</span>
            </a>
            <a href="{{ route('export.pdf.universal', ['model' => 'Attendance']) }}" data-queue-export="true" data-export-title="Rekapitulasi Presensi Kelas {{ $classroom->name }} (PDF)"
                class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                :class="accentClasses[accentColor].bg">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Cetak PDF</span>
            </a>
        </div>



        {{-- Date Filter & Self-Attendance Token Management Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            {{-- Date Filter Card --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <form method="GET" action="{{ route('attendances.manage', $classroom->id) }}" class="flex flex-col gap-3">
                    <label for="date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                        Tanggal Presensi
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="date" name="date" id="date" value="{{ $date }}"
                            class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2" :class="accentClasses[accentColor].focus">
                        <button type="submit" class="px-4 py-2 text-white text-xs font-semibold rounded-xl shadow transition-all duration-200 hover:shadow-md hover:-translate-y-0.5 active:scale-95 whitespace-nowrap" :class="accentClasses[accentColor].bg">
                            Ubah
                        </button>
                    </div>
                </form>
            </div>

            {{-- Teacher Self-Attendance Token Session Panel --}}
            <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <h3 class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-3">
                    <span class="inline-flex items-center gap-1.5"><x-heroicon-o-bolt class="w-4 h-4 text-amber-500" /> Buka Token Mandiri Siswa Hari Ini ({{ date('d M Y', strtotime($date)) }})</span>
                </h3>
                
                @php
                    // Fetch courses linked to this classroom along with any active attendance token
                    $classroomCourses = \App\Modules\Academic\Models\Course::with(['subject', 'activeAttendanceToken'])
                        ->where('classroom_id', $classroom->id)
                        ->get();
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @forelse($classroomCourses as $crs)
                        {{-- Retrieve the active token record for this course, if any --}}
                        @php $token = $crs->activeAttendanceToken; @endphp
                        <div class="p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-200 dark:border-slate-700/60 flex items-center justify-between">
                            <div>
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block">
                                    {{ $crs->subject->name ?? 'Mapel' }}
                                </span>
                                @if($token && $token->is_active)
                                    <span class="text-[11px] font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                        TOKEN: {{ $token->token }}
                                    </span>
                                @else
                                    <span class="text-[10px] text-slate-400">Sesi Belum Buka</span>
                                @endif
                            </div>

                            @if($token && $token->is_active)
                                @php
                                    // Pre-formatted WhatsApp broadcast message containing the active 6-digit token
                                    $waTokenMsg = "Halo siswa kelas {$classroom->name}, sesi presensi *" . ($crs->subject->name ?? 'Mapel') . "* tanggal " . date('d M Y', strtotime($date)) . " sudah DIBUKA.\nMasukkan Token: *{$token->token}* di Portal Siswa.";
                                @endphp
                                {{-- Active Token Actions: Copy WhatsApp Message & Close Session --}}
                                <div class="flex items-center gap-1.5" x-data="{ copiedToken: false }">
                                    <button type="button"
                                        @click="navigator.clipboard?.writeText(@js($waTokenMsg)); copiedToken = true; setTimeout(() => copiedToken = false, 2000)"
                                        class="px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 rounded-xl transition">
                                        <span x-text="copiedToken ? 'Tersalin!' : 'Salin WA'">Salin WA</span>
                                    </button>
                                    <form action="{{ route('courses.close-attendance', $crs->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-all duration-200 shadow-sm active:scale-95">
                                            Tutup Sesi
                                        </button>
                                    </form>
                                </div>
                            @else
                                {{-- Open Token Session Form --}}
                                <form action="{{ route('courses.open-attendance', $crs->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-white rounded-xl transition-all duration-200 shadow-sm hover:shadow-md hover:-translate-y-0.5 active:scale-95" :class="accentClasses[accentColor].bg">
                                        Buka Token
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 col-span-full">Belum ada mata pelajaran terhubung di kelas ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Manual Attendance Form Card --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300" id="attendance-manage-card">
            <form action="{{ route('attendances.store', $classroom->id) }}" method="POST" id="attendance-manage-form">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">

                {{-- Live Attendance Status Counters & 1-Click Mark All Present Toolbar --}}
                @if($students->isNotEmpty())
                    <div class="px-5 py-3.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        {{-- Real-time Status Summary Badges (Updated by recountAttendanceSummary) --}}
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                Hadir: <span id="att-cnt-present">0</span>
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                Terlambat: <span id="att-cnt-late">0</span>
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                Sakit: <span id="att-cnt-sick">0</span>
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-yellow-50 dark:bg-yellow-950/40 text-yellow-700 dark:text-yellow-300 border border-yellow-200 dark:border-yellow-800">
                                Izin: <span id="att-cnt-permission">0</span>
                            </span>
                            <span class="px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                Alfa: <span id="att-cnt-absent">0</span>
                            </span>
                        </div>
                        {{-- Quick Action: Set Every Student to Present --}}
                        <button type="button" onclick="window.markAllStudentsPresent && window.markAllStudentsPresent()"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition active:scale-95">
                            <x-heroicon-o-check-circle class="w-4 h-4" />
                            1-Klik Tandai Semua Hadir
                        </button>
                    </div>
                @endif

                {{-- Student Attendance Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">No</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Nama Siswa</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-32">NIS</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-72">Status Kehadiran</th>
                                <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-24">WA Ortu</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($students as $student)
                                @php
                                    // Default to 'present' if no attendance record exists yet for this date
                                    $att = $attendances->get($student->id);
                                    $statusVal = $att ? $att->status : 'present';
                                    // Normalize parent or student phone number to international 62 format for WhatsApp
                                    $waRawParent = $student->parent?->phone ?? $student->user?->phone ?? '';
                                    $waDigitsParent = preg_replace('/[^0-9]/', '', (string) $waRawParent);
                                    if (str_starts_with($waDigitsParent, '0')) {
                                        $waDigitsParent = '62' . substr($waDigitsParent, 1);
                                    }
                                    $waParentText = "Assalamu'alaikum / Halo Bapak/Ibu Wali dari *" . ($student->user->name ?? 'Siswa') . "* (Kelas {$classroom->name}), kami dari guru pengampu mengonfirmasi kehadiran ananda pada tanggal " . date('d M Y', strtotime($date)) . ".";
                                    $waParentUrl = $waDigitsParent !== ''
                                        ? ('https://wa.me/' . $waDigitsParent . '?text=' . rawurlencode($waParentText))
                                        : ('https://wa.me/?text=' . rawurlencode($waParentText));
                                @endphp
                                <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                    <td class="px-5 py-4 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $student->user->name ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-slate-500 dark:text-slate-400 font-mono text-center">
                                        {{ $student->nis ?? '-' }}
                                    </td>
                                    {{-- Attendance Status Radio Group --}}
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-center gap-3">
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="attendance[{{ $student->id }}]" value="present" 
                                                    {{ $statusVal === 'present' ? 'checked' : '' }}
                                                    onchange="window.recountAttendanceSummary && window.recountAttendanceSummary()"
                                                    class="att-radio form-radio text-emerald-600 focus:ring-emerald-500">
                                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Hadir</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="attendance[{{ $student->id }}]" value="late" 
                                                    {{ $statusVal === 'late' ? 'checked' : '' }}
                                                    onchange="window.recountAttendanceSummary && window.recountAttendanceSummary()"
                                                    class="att-radio form-radio text-amber-500 focus:ring-amber-500">
                                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Terlambat</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="attendance[{{ $student->id }}]" value="sick" 
                                                    {{ $statusVal === 'sick' ? 'checked' : '' }}
                                                    onchange="window.recountAttendanceSummary && window.recountAttendanceSummary()"
                                                    class="att-radio form-radio text-blue-600 focus:ring-blue-500">
                                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Sakit</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="attendance[{{ $student->id }}]" value="permission" 
                                                    {{ $statusVal === 'permission' ? 'checked' : '' }}
                                                    onchange="window.recountAttendanceSummary && window.recountAttendanceSummary()"
                                                    class="att-radio form-radio text-yellow-600 focus:ring-yellow-500">
                                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Izin</span>
                                            </label>
                                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="attendance[{{ $student->id }}]" value="absent" 
                                                    {{ $statusVal === 'absent' ? 'checked' : '' }}
                                                    onchange="window.recountAttendanceSummary && window.recountAttendanceSummary()"
                                                    class="att-radio form-radio text-red-600 focus:ring-red-500">
                                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Alfa</span>
                                            </label>
                                        </div>
                                    </td>
                                    {{-- Direct WhatsApp Parent Notification Link --}}
                                    <td class="px-5 py-4 text-center">
                                        <a href="{{ $waParentUrl }}" target="_blank" rel="noopener noreferrer"
                                           title="Hubungi Orang Tua / Wali via WhatsApp"
                                           class="inline-flex items-center justify-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 text-[11px] font-bold transition">
                                            <i class="fa-brands fa-whatsapp"></i>
                                            <span>WA</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                {{-- Empty Classroom State --}}
                                <tr>
                                    <td colspan="5" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                                        Tidak ada siswa di kelas ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Form Footer: Back & Save Manual Attendance Buttons --}}
                @if($students->isNotEmpty())
                    <div class="p-5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3 bg-slate-50/50 dark:bg-slate-800/10">
                        <a href="{{ route('attendances.index') }}"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm">
                            <span>Kembali</span>
                        </a>
                        <button type="submit"
                            class="flex items-center justify-center gap-2 px-5 h-10 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95 transition-all duration-200"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                            <span>Simpan Presensi Manual</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>

    </div>

    {{-- Live Attendance Counter & Bulk Action Script --}}
    <script>
        (function () {
            // Tally all currently checked attendance radio inputs and update the summary badge counters
            window.recountAttendanceSummary = function () {
                const counts = { present: 0, late: 0, sick: 0, permission: 0, absent: 0 };
                document.querySelectorAll('#attendance-manage-form input.att-radio:checked').forEach(function (el) {
                    if (Object.prototype.hasOwnProperty.call(counts, el.value)) {
                        counts[el.value]++;
                    }
                });
                Object.keys(counts).forEach(function (k) {
                    const node = document.getElementById('att-cnt-' + k);
                    if (node) node.textContent = String(counts[k]);
                });
            };
            // Select the "present" radio option for every student in the table and refresh the summary counts
            window.markAllStudentsPresent = function () {
                document.querySelectorAll('#attendance-manage-form input.att-radio[value="present"]').forEach(function (el) {
                    el.checked = true;
                });
                window.recountAttendanceSummary();
            };
            // Initialize counters both on DOMContentLoaded and immediately if the DOM is already ready
            document.addEventListener('DOMContentLoaded', window.recountAttendanceSummary);
            window.recountAttendanceSummary();
        })();
    </script>

@endsection