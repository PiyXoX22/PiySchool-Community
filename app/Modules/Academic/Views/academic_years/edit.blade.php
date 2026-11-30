{{--
    Academic Year Edit Form
    Purpose: Allows administrators to update an existing academic year's name or active/archived status.
    Key variables:
      - $academicYear (AcademicYear model): The selected academic year record being edited (id, name, status).
      - $errors (Laravel ViewErrorBag): Validation errors returned after a failed update.
      - old('name', ...), old('status', ...): Preserves user input after validation errors or falls back to existing values.
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - Update the academic year label and active status.
      - Submit the form via PUT to route('academic-years.update', $academicYear->id).
      - Cancel or return to the academic years list (route('academic-years.index')).
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div class="flex items-center gap-4">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Tahun Ajaran</h1>
            </div>

            {{-- Breadcrumb Trail --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}"
                    class="hover:text-slate-800 dark:hover:text-slate-200 transition font-medium">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('academic-years.index') }}"
                    class="hover:text-slate-800 dark:hover:text-slate-200 transition font-medium">
                    Tahun Ajaran
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Edit
                </span>
            </div>
        </div>

        {{-- Sub-Section Header: Edit Icon, Description & Back Button --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 mb-8">
            <div>
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center transition-colors duration-200 shadow-sm"
                        :class="accentClasses[accentColor].activeBg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" :class="accentClasses[accentColor].text"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight leading-none">
                            Edit Tahun Ajaran
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">
                            Ubah data periode tahun akademik terpilih.
                        </p>
                    </div>
                </div>
            </div>

            {{-- Return to Academic Years Index --}}
            <a href="{{ route('academic-years.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 shadow-sm hover:shadow active:scale-95 transition duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2"
                    stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
                Kembali
            </a>
        </div>

        {{-- Form Card --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800 overflow-hidden transition-colors duration-300">
            {{-- Form Card Banner --}}
            <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 transition-colors duration-300"
                :class="accentClasses[accentColor].solidBtn">
                <h2 class="text-lg font-bold tracking-tight">
                    Formulir Ubah Tahun Ajaran
                </h2>
                <p class="opacity-80 text-xs mt-1">
                    Lengkapi seluruh data berikut dengan benar.
                </p>
            </div>

            {{-- Update Academic Year Form (Spoofs PUT HTTP Method) --}}
            <form action="{{ route('academic-years.update', $academicYear->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="p-6 lg:p-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        {{-- Academic Year Name Input --}}
                        <div>
                            <label class="block text-xs font-bold tracking-wider mb-2 text-slate-600 dark:text-slate-400">
                                Nama Tahun Ajaran <span class="text-red-500">*</span>
                            </label>

                            <div class="relative">
                                <input type="text" name="name" value="{{ old('name', $academicYear->name) }}"
                                    placeholder="Contoh : 2025/2026"
                                    class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-4 py-3 text-sm focus:ring-2 transition-colors duration-150"
                                    :class="accentClasses[accentColor].focus">
                            </div>

                            {{-- Validation Error for Name --}}
                            @error('name')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-2">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Active Status Dropdown --}}
                        <div>
                            <label class="block text-xs font-bold tracking-wider mb-2 text-slate-600 dark:text-slate-400">
                                Status Aktif <span class="text-red-500">*</span>
                            </label>

                            <div class="relative">
                                <select name="status"
                                    class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-4 py-3 text-sm focus:ring-2 transition-colors duration-150"
                                    :class="accentClasses[accentColor].focus">
                                    <option value="inactive" {{ old('status', $academicYear->status) === 'inactive' ? 'selected' : '' }}>Tidak Aktif (Arsip)</option>
                                    <option value="active" {{ old('status', $academicYear->status) === 'active' ? 'selected' : '' }}>Aktif</option>
                                </select>
                            </div>

                            {{-- Validation Error for Status --}}
                            @error('status')
                                <p class="text-red-500 dark:text-red-400 text-xs mt-2">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- Form Footer: Cancel & Submit Buttons --}}
                <div
                    class="border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/20 px-6 py-4 flex justify-end gap-3 transition-colors duration-300">
                    <a href="{{ route('academic-years.index') }}"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700/50 text-slate-700 dark:text-slate-300 font-semibold text-sm transition shadow-sm hover:shadow active:scale-95">
                        Batal
                    </a>

                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-xl text-white font-semibold text-sm shadow-sm hover:shadow-md hover:-translate-y-0.5 active:scale-95 transition-all duration-150"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Simpan Data
                    </button>
                </div>

            </form>
        </div>

    </div>

@endsection