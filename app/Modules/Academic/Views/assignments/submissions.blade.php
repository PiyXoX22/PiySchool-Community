{{--
    Assignment Submissions & Grading Page
    Purpose: Allows teachers to review student file submissions and assign numeric grades (0-100) for an assignment.
    Key variables:
      - $course (Course model): Parent course containing classroom details (id, classroom->name).
      - $assignment (Assignment model): Target assignment (id, title, description, due_date).
      - $students (Collection or LengthAwarePaginator): Students enrolled in the course's classroom (id, nis, user->name).
      - $submissions (Collection): AssignmentSubmission records keyed by student_id (file_path, submitted_at, grade).
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - View assignment details and deadline.
      - Open or download a student's attached submission file.
      - Enter and save a grade (0-100) for each student (POST route('assignments.grade', ...)).
      - Paginate through the student list if multiple pages exist.
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Pengumpulan & Penilaian</h1>
            </div>

            {{-- Breadcrumb Trail --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2500/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('courses.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    E-learning
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('assignments.index', $course->id) }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Tugas
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Pengumpulan
                </span>
            </div>
        </div>


        {{-- Assignment Details Summary Card --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-6 mb-6 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-1">Tugas: {{ $assignment->title }}</h2>
            @if($assignment->description)
                <p class="text-xs text-slate-500 dark:text-slate-400 mb-3">{{ $assignment->description }}</p>
            @endif
            <div class="inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-2.5 py-1 rounded-lg text-[10px] font-bold">
                Tenggat: {{ $assignment->due_date->format('d M Y H:i') }}
            </div>
        </div>

        {{-- Submissions Table Card Container --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Table Header Banner --}}
            <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100 leading-none">
                    Daftar Pengumpulan Kelas ({{ $course->classroom->name ?? '-' }})
                </h3>
            </div>

            {{-- Student Submissions & Grading Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">
                                No
                            </th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">
                                Siswa
                            </th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Berkas Tugas
                            </th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Diserahkan Pada
                            </th>
                            <th class="px-5 py-3 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-40">
                                Nilai (0-100)
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $student)
                            @php
                                // Look up this student's submission record (returns null if not submitted yet)
                                $sub = $submissions->get($student->id);
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-4 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                    {{ $loop->iteration }}
                                </td>
                                {{-- Student Name & NIS --}}
                                <td class="px-5 py-4">
                                    <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $student->user->name ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-slate-400 dark:text-slate-500 font-mono">
                                        NIS: {{ $student->nis ?? '-' }}
                                    </div>
                                </td>
                                {{-- Uploaded Attachment Link --}}
                                <td class="px-5 py-4 text-center">
                                    @if($sub && $sub->file_path)
                                        <a href="{{ asset($sub->file_path) }}" target="_blank" class="inline-flex items-center gap-1 bg-indigo-50 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-400 px-2.5 py-1 rounded-lg text-xs font-semibold hover:underline">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            Lampiran
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400 dark:text-slate-500 italic">
                                            Belum mengunggah
                                        </span>
                                    @endif
                                </td>
                                {{-- Submission Timestamp / Status --}}
                                <td class="px-5 py-4 text-center">
                                    @if($sub && $sub->submitted_at)
                                        <span class="text-xs text-slate-600 dark:text-slate-300">
                                            {{ $sub->submitted_at->format('d M Y H:i') }}
                                        </span>
                                    @else
                                        <span class="text-xs text-red-500 font-medium font-mono uppercase bg-red-50 dark:bg-red-950/20 px-2 py-0.5 rounded">
                                            Belum
                                        </span>
                                    @endif
                                </td>
                                {{-- Inline Grade Input & Save Form --}}
                                <td class="px-5 py-4 text-center">
                                    <form action="{{ route('assignments.grade', [$course->id, $assignment->id, $student->id]) }}" method="POST" class="flex gap-2">
                                        @csrf
                                        <input type="number" name="grade" step="0.01" min="0" max="100" 
                                            value="{{ old('grade', $sub ? $sub->grade : '') }}" 
                                            placeholder="--" 
                                            class="w-16 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center rounded-lg py-1 text-xs text-slate-800 dark:text-slate-100 focus:outline-none">
                                        <button type="submit" class="px-2.5 py-1 bg-green-600 hover:bg-green-700 text-white text-[10px] font-semibold rounded-lg transition duration-150 hover:scale-[1.02] active:scale-[0.98] transition-all" :class="accentClasses[accentColor].bg">
                                            Nilai
                                        </button>
                                    </form>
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

            {{-- Pagination Links (Rendered only when $students is paginated) --}}
            @if(isset($students) && method_exists($students, 'hasPages') && $students->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                    {{ $students->links() }}
                </div>
            @endif

            </div>
        </div>

    </div>

@endsection