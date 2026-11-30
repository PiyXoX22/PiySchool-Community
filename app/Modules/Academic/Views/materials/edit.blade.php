{{-- 
    View: app\Modules\Academic\Views\materials\edit.blade.php
    Purpose: Form page to edit an existing record of materials in the Academic module (fields are pre-filled from the model).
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
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Materi</h1>
            </div>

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
                <a href="{{ route('materials.index', $course->id) }}"
                    class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Materi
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

        {{-- Form Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Form Header --}}
            <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                    Formulir Edit Materi Pembelajaran
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Perbarui lampiran atau deskripsi isi materi di kelas ini.
                </p>
            </div>

            {{-- Form Body --}}
            <form action="{{ route('materials.update', [$course->id, $material->id]) }}" method="POST"
                enctype="multipart/form-data" class="p-5 space-y-4">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                @method('PUT')

                <div>
                    <label for="title"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Judul Materi
                    </label>
                    <input type="text" name="title" id="title" value="{{ old('title', $material->title) }}" required
                        placeholder="Contoh: Bab 1 Pengenalan Aljabar"
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('title')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="content"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Deskripsi/Isi Materi (Opsional)
                    </label>
                    <textarea name="content" id="content" rows="6"
                        placeholder="Tuliskan materi atau instruksi membaca di sini..."
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">{{ old('content', $material->content) }}</textarea>
                    @error('content')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="file"
                        class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Ganti File Lampiran (PDF, Word, PPT, Image, ZIP)
                    </label>
                    <input type="file" name="file" id="file" accept="video/*,image/*,.pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip"
                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @if($material->file_path)
                        <p class="mt-2 text-[10px] text-slate-500 dark:text-slate-400">
                            File aktif saat ini:
                            <a href="{{ asset($material->file_path) }}" target="_blank"
                                class="text-indigo-600 hover:underline font-semibold dark:text-indigo-400">
                                {{ basename($material->file_path) }}
                            </a>
                        </p>
                    @endif
                    @error('file')
                        <p class="mt-1 text-[10px] text-red-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('materials.index', $course->id) }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-4 py-2 hover:scale-[1.02] active:scale-[0.98] transition-all" :class="accentClasses[accentColor].bg" data-accent="true text-white text-xs font-semibold rounded-xl shadow-md hover:shadow-lg transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

    </div>

@endsection