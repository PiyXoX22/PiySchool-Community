{{--
    Classroom Edit Page
    Purpose: Provides a pre-filled form to update an existing classroom's name, grade level, and department.
    Key variables:
      - $classroom: The Classroom model instance being edited.
      - $groupedGradeLevels (optional): Grade levels grouped by education stage (PAUD to University).
      - $gradeLevels: Flat collection of grade levels used as a fallback if $groupedGradeLevels is empty.
      - $departments: Collection of available academic departments/majors.
    Main actions: Modify classroom details and submit via PUT to classrooms.update or cancel back to the list.
--}}
@extends('layouts.app')

@section('content')

    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Kelas</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('classrooms.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Kelas</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Edit</span>
            </div>
        </div>

        {{-- Classroom Edit Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <form method="POST" action="{{ route('classrooms.update', $classroom->id) }}">
                @csrf
                @method('PUT')
                <div class="p-6 space-y-5">

                    {{-- Classroom Name Input --}}
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nama Kelas</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $classroom->name) }}" placeholder="Contoh: X RPL 1"
                            class="w-full bg-white dark:bg-slate-800 border @error('name') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Grade Level Dropdown (pre-selects the classroom's current grade level) --}}
                    <div>
                        <label for="grade_level_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Tingkat Kelas (PAUD s.d. Kuliah)</label>
                        <select name="grade_level_id" id="grade_level_id"
                            class="w-full bg-white dark:bg-slate-800 border @error('grade_level_id') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            <option value="">-- Pilih Tingkat Kelas --</option>
                            @if(!empty($groupedGradeLevels))
                                @foreach($groupedGradeLevels as $groupName => $items)
                                    <optgroup label="{{ $groupName }}">
                                        @foreach($items as $gl)
                                            <option value="{{ $gl->id }}" {{ old('grade_level_id', $classroom->grade_level_id) == $gl->id ? 'selected' : '' }}>
                                                {{ $gl->name }} ({{ $gl->level }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            @else
                                @foreach($gradeLevels as $gl)
                                    <option value="{{ $gl->id }}" {{ old('grade_level_id', $classroom->grade_level_id) == $gl->id ? 'selected' : '' }}>
                                        {{ $gl->name }} ({{ $gl->level }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                        @error('grade_level_id')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Department Select Dropdown (pre-selects the classroom's current department) --}}
                    <div>
                        <label for="department_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Jurusan</label>
                        <select name="department_id" id="department_id"
                            class="w-full bg-white dark:bg-slate-800 border @error('department_id') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            <option value="">-- Pilih Jurusan --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $classroom->department_id) == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }} ({{ $dept->code }})
                                </option>
                            @endforeach
                        </select>
                        @error('department_id')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Form Action Buttons (Cancel & Save) --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('classrooms.index') }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 active:scale-95 transition-all">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2 text-white text-xs sm:text-sm font-semibold rounded-xl transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        Simpan
                    </button>
                </div>
            </form>
        </div>

    </div>

@endsection
