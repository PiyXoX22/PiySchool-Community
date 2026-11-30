{{--
    Student Self-Attendance Portal
    Purpose: Allows students to view their daily attendance status, review today's class schedule, and check in using a 6-digit token provided by their teacher.
    Key variables:
      - $student (Student model): Authenticated student profile with user (name) and classroom (name).
      - $attendance (Attendance model|null): Today's attendance record for the student (status: present, absent, etc.).
      - $noClassroom (bool, optional): True when the student has not yet been assigned to a classroom.
      - $courses (Collection): Active e-learning courses for the student's classroom (id, subject_id, subject, teacher->user, activeAttendanceToken).
      - $schedules (Collection): Today's lesson schedules grouped by subject_id (start_time, end_time).
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - Check today's overall attendance status badge.
      - View subject schedules and assigned teachers.
      - Enter and submit a 6-digit attendance token when a teacher opens a session (POST route('courses.submit-attendance', $course->id)).
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Presensi Kelas Hari Ini
                </h1>
            </div>

            {{-- Breadcrumb Trail --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Presensi Kelas
                </span>
            </div>
        </div>

        {{-- Daily Attendance Summary Banner --}}
        <div class="mb-6 p-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm transition-all duration-300">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-300">
                        Profil & Status Kehadiran Anda
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Siswa: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $student->user?->name ?? session('nama') }}</span> | Kelas: <span class="font-mono text-slate-700 dark:text-slate-300">{{ $student->classroom?->name ?? '-' }}</span>
                    </p>
                </div>
                {{-- Today's Attendance Status Badge --}}
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-500 dark:text-slate-400">Status Harian: </span>
                    @if($attendance)
                        @if($attendance->status === 'present')
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-green-500 text-white">
                                Hadir
                            </span>
                        @elseif($attendance->status === 'absent')
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-red-500 text-white">
                                Alfa
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-yellow-500 text-white">
                                {{ ucfirst($attendance->status) }}
                            </span>
                        @endif
                    @else
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-bold bg-slate-300 dark:bg-slate-700 text-slate-700 dark:text-slate-300">
                            Belum Presensi
                        </span>
                    @endif
                </div>
            </div>
        </div>



        {{-- Unassigned Classroom Notice vs. Active Courses List --}}
        @if(isset($noClassroom) && $noClassroom)
            {{-- Empty State: Student Not Yet Assigned to a Classroom --}}
            <div class="bg-white dark:bg-slate-900 p-8 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
                <div class="w-16 h-16 bg-amber-50 dark:bg-amber-950/20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 text-amber-500">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">Profil / Kelas Belum Aktif</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 max-w-md mx-auto leading-relaxed">
                    Akun Anda belum dikaitkan dengan rombel (kelas) oleh Administrator atau Kepala Sekolah. Silakan hubungi admin sekolah Anda untuk mendapatkan penempatan kelas agar Anda dapat mengikuti pembelajaran dan presensi.
                </p>
            </div>
        @else
            {{-- Subjects & Class Schedule Card --}}
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">
                {{-- Card Header --}}
                <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100 leading-none">
                        Daftar Mata Pelajaran & Jam Kelas
                    </h2>
                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                        Masukkan token kelas yang diberikan oleh Guru sesuai dengan mata pelajaran dan jam aktif hari ini.
                    </p>
                </div>

                {{-- Course Attendance Rows --}}
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($courses as $course)
                        @php
                            // Fetch today's schedule slots and active attendance token for this subject
                            $subjectSchedules = $schedules->get($course->subject_id) ?? collect();
                            $activeToken = $course->activeAttendanceToken;
                        @endphp
                        <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/10 transition">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                                        {{ $course->subject?->name ?? 'Mata Pelajaran' }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-mono">
                                        {{ $course->subject?->code ?? '-' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    Guru: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $course->teacher?->user?->name ?? 'Guru Pengampu Belum Ditugaskan' }}</span>
                                </p>

                                {{-- Class Schedule Time Slots --}}
                                <div class="mt-2 flex items-center gap-1.5 text-xs text-slate-400 dark:text-slate-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 text-slate-400">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    <span>Jam Kelas:</span>
                                    @if($subjectSchedules->isNotEmpty())
                                        @foreach($subjectSchedules as $sch)
                                            <span class="font-mono bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-slate-700 dark:text-slate-300">
                                                {{ substr($sch->start_time, 0, 5) }} - {{ substr($sch->end_time, 0, 5) }}
                                            </span>
                                        @endforeach
                                    @else
                                        <span class="italic text-slate-400 dark:text-slate-600">Tidak ada jadwal untuk hari ini</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Token Check-In Form or Attendance Status Badge --}}
                            <div class="flex flex-col sm:items-end gap-2">
                                @if($attendance && $attendance->status === 'present')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-green-50 text-green-700 dark:bg-green-950/20 dark:text-green-400">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Hadir
                                    </span>
                                @elseif($attendance && $attendance->status === 'absent')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-red-50 text-red-700 dark:bg-red-950/20 dark:text-red-400">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        Alfa (Terlambat/Ditutup)
                                    </span>
                                @elseif($activeToken && $activeToken->is_active)
                                    {{-- Active Session: 6-Digit Token Submission Form --}}
                                    <form action="{{ route('courses.submit-attendance', $course->id) }}" method="POST" class="flex items-center gap-2">
                                        @csrf
                                        <input type="text" name="token" placeholder="6 Digit Token" required
                                            class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-lg px-2.5 py-1.5 text-xs text-slate-800 dark:text-slate-200 focus:ring-1 focus:ring-indigo-500 focus:outline-none uppercase tracking-widest text-center w-28 font-semibold">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white hover:scale-[1.02] active:scale-[0.98] transition-all" :class="accentClasses[accentColor].bg" data-accent="true transition shadow-sm hover:shadow-md active:scale-95">
                                            Absen Masuk
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                                        Presensi Ditutup / Belum Dibuka
                                    </span>
                                @endif
                            </div>
                        </div>
                    @empty
                        {{-- Empty Courses State --}}
                        <div class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                            Belum ada kelas e-learning terdaftar untuk kelas Anda hari ini.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

@endsection