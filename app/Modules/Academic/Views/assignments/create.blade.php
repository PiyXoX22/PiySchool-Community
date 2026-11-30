{{--
    Create Assignment Form
    Purpose: Allows teachers to create a new e-learning assignment for a specific course.
    Key variables:
      - $course (Course model): The target course receiving the new assignment (id, subject->name).
      - $errors (Laravel ViewErrorBag): Validation errors returned on failed submission.
      - old('title'), old('description'), old('due_date'): Preserved form values after validation errors.
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - Enter the assignment title, instructions, and submission deadline.
      - Submit the form to store the assignment (POST route('assignments.store', $course->id)).
      - Cancel and return to the course assignments list (route('assignments.index', $course->id)).
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Buat Tugas Baru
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
                <a href="{{ route('courses.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    E-learning
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('assignments.index', $course->id) }}"
                    class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Tugas
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Buat
                </span>
            </div>
        </div>

        {{-- Form Card Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Form Header --}}
            <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                    Formulir Pembuatan Tugas
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Buat tugas baru untuk kelas {{ $course->subject->name ?? '-' }}.
                </p>
            </div>

            {{-- Create Assignment Form --}}
            <form action="{{ route('assignments.store', $course->id) }}" method="POST" class="p-5 space-y-4">
                @csrf

                {{-- Assignment Title Field --}}
                <div>
                    <label for="title"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Judul Tugas
                    </label>
                    <input type="text" name="title" id="title" value="{{ old('title') }}" required
                        placeholder="Contoh: Latihan Soal Aljabar Linear"
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('title')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Assignment Instructions / Description Field --}}
                <div>
                    <label for="description"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Deskripsi/Instruksi Tugas
                    </label>
                    <textarea name="description" id="description" rows="6"
                        placeholder="Berikan petunjuk langkah-langkah pengerjaan tugas kepada siswa di sini..."
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Submission Deadline Datetime Field --}}
                <div>
                    <label for="due_date"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Tenggat Waktu Pengumpulan (Deadline)
                    </label>
                    <input type="datetime-local" name="due_date" id="due_date" value="{{ old('due_date') }}" required
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('due_date')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Form Actions: Cancel & Submit --}}
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('assignments.index', $course->id) }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 hover:scale-[1.02] active:scale-[0.98] transition-all" :class="accentClasses[accentColor].bg" data-accent="true text-white text-xs font-semibold rounded-xl shadow-md hover:shadow-lg transition">
                        Simpan Tugas
                    </button>
                </div>
            </form>
        </div>

    </div>

@endsection