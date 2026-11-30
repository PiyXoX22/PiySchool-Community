{{-- 
    View: app\Modules\Arsip\Views\documents\edit.blade.php
    Purpose: Form page to edit an existing record of documents in the Arsip module (fields are pre-filled from the model).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Arsip/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')
    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Header & Breadcrumb --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Dokumen Digital</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('arsip.documents.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dokumen Digital</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Edit</span>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="max-w-4xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form action="{{ route('arsip.documents.update', $document->id) }}" method="POST" enctype="multipart/form-data">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                @method('PUT')

                <div class="p-6 space-y-5">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Dokumen: {{ $document->title }}</h3>

                    <div>
                        <label for="title" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Judul Dokumen <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="title" id="title" value="{{ old('title', $document->title) }}" required
                            class="w-full bg-white dark:bg-slate-800 border @error('title') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('title')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="category_id" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Kategori Arsip <span class="text-red-500">*</span>
                            </label>
                            <select name="category_id" id="category_id" required
                                class="w-full bg-white dark:bg-slate-800 border @error('category_id') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id', $document->category_id) == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="document_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Tanggal Dokumen <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="document_date" id="document_date" value="{{ old('document_date', \Carbon\Carbon::parse($document->document_date)->format('Y-m-d')) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('document_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('document_date')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Ganti Berkas File (Opsional - Kosongkan jika tetap menggunakan berkas lama)
                        </label>
                        @if($document->file_path)
                            <div class="mb-2 p-3 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
                                <span class="text-slate-600 dark:text-slate-300 font-medium">Berkas saat ini tersimpan di server</span>
                                <a href="{{ route('arsip.documents.download', $document->id) }}" class="text-blue-600 dark:text-blue-400 font-bold hover:underline">Unduh Berkas Lama</a>
                            </div>
                        @endif
                        <input type="file" name="file"
                            class="w-full bg-white dark:bg-slate-800 border @error('file') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2 px-3 text-xs text-slate-600 dark:text-slate-300 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-700 file:text-slate-700 dark:file:text-slate-200 hover:file:bg-slate-200">
                        @error('file')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tags" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Tags / Label (Pisahkan dengan tanda koma)
                        </label>
                        <input type="text" name="tags" id="tags" value="{{ old('tags', $document->tags) }}"
                            class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Keterangan / Ringkasan Tambahan
                        </label>
                        <textarea name="description" id="description" rows="3"
                            class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">{{ old('description', $document->description) }}</textarea>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('arsip.documents.index') }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-95 transition-all">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2 text-white text-xs sm:text-sm font-semibold rounded-xl transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

    </div>
@endsection
