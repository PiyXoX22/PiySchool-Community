{{--
    E-Learning Course Creation Page
    Purpose: Provides a form to map a subject, classroom, and teacher into a new e-learning course.
    Key variables:
      - $subjects: Collection of available subjects.
      - $classrooms: Collection of available classrooms.
      - $teachers: Collection of available teachers (with related user info and NIP).
    Main actions: Select the subject, classroom, and teacher, then submit via POST to courses.store or cancel.
--}}
@extends('layouts.app')

@section('content')

    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Page Header (Main Title & Breadcrumb Navigation) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Tambah Kelas
                    E-learning</h1>
            </div>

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
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Tambah
                </span>
            </div>
        </div>

        {{-- Course Creation Form Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Form Card Header --}}
            <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                    Formulir Kelas E-learning Baru
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Isi detail mata pelajaran, kelas, dan guru pengajar.
                </p>
            </div>

            {{-- Form Body --}}
            <form action="{{ route('courses.store') }}" method="POST" class="p-5 space-y-4">
                @csrf

                {{-- Subject Select Dropdown --}}
                <div>
                    <label for="subject_id"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Mata Pelajaran
                    </label>
                    <select name="subject_id" id="subject_id"
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Mata Pelajaran --</option>
                        @foreach($subjects as $item)
                            <option value="{{ $item->id }}" {{ old('subject_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->name }} ({{ $item->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('subject_id')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Classroom Select Dropdown --}}
                <div>
                    <label for="classroom_id"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Kelas
                    </label>
                    <select name="classroom_id" id="classroom_id"
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Kelas --</option>
                        @foreach($classrooms as $item)
                            <option value="{{ $item->id }}" {{ old('classroom_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('classroom_id')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Teacher Select Dropdown --}}
                <div>
                    <label for="teacher_id"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Guru Pengajar
                    </label>
                    <select name="teacher_id" id="teacher_id"
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Guru --</option>
                        @foreach($teachers as $item)
                            <option value="{{ $item->id }}" {{ old('teacher_id') == $item->id ? 'selected' : '' }}>
                                {{ $item->user->name ?? '-' }} (NIP. {{ $item->nip ?? '-' }})
                            </option>
                        @endforeach
                    </select>
                    @error('teacher_id')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Form Action Buttons (Cancel & Save) --}}
                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('courses.index') }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 hover:scale-[1.02] active:scale-[0.98] transition-all" :class="accentClasses[accentColor].bg" data-accent="true text-white text-xs font-semibold rounded-xl shadow-md hover:shadow-lg transition">
                        Simpan
                    </button>
                </div>
            </form>
        </div>

    </div>

@endsection