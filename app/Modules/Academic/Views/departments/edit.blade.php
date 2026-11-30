{{--
    Edit Department View
    Purpose: Provides a form to update an existing academic department's code and name.
    Key variables:
      - $department: The Department model instance being edited (uses $department->id, ->code, ->name).
    Main user actions:
      - Update the department code or full name and submit via PUT to `departments.update`.
      - Cancel and return to the departments list (`departments.index`).
--}}
@extends('layouts.app')

@section('content')

    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Jurusan</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('departments.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Jurusan</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Edit</span>
            </div>
        </div>

        {{-- Edit Department Form Card --}}
        <div class="max-w-2xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
            <form method="POST" action="{{ route('departments.update', $department->id) }}">
                @csrf
                @method('PUT')
                <div class="p-6 space-y-5">

                    {{-- Department Code Field --}}
                    <div>
                        <label for="code" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Kode Jurusan</label>
                        <input type="text" name="code" id="code" value="{{ old('code', $department->code) }}" placeholder="Contoh: RPL"
                            class="w-full bg-white dark:bg-slate-800 border @error('code') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-mono uppercase">
                        @error('code')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Department Name Field --}}
                    <div>
                        <label for="name" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">Nama Jurusan</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $department->name) }}" placeholder="Contoh: Rekayasa Perangkat Lunak"
                            class="w-full bg-white dark:bg-slate-800 border @error('name') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                {{-- Form Action Buttons (Cancel & Save) --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('departments.index') }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 active:scale-95 transition-all">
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
