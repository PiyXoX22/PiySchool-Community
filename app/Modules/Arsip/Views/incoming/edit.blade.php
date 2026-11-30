{{-- 
    View: app\Modules\Arsip\Views\incoming\edit.blade.php
    Purpose: Form page to edit an existing record of incoming in the Arsip module (fields are pre-filled from the model).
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
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Edit Surat Masuk</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('arsip.incoming.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Surat Masuk</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Edit</span>
            </div>
        </div>

        {{-- Form Card --}}
        <div class="max-w-4xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form action="{{ route('arsip.incoming.update', $mail->id) }}" method="POST" enctype="multipart/form-data">
                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                @csrf
                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                @method('PUT')

                <div class="p-6 space-y-5">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Surat: {{ $mail->mail_number }}</h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="mail_number" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Nomor Surat <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="mail_number" id="mail_number" value="{{ old('mail_number', $mail->mail_number) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('mail_number') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('mail_number')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="sender" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Pengirim / Instansi Asal <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="sender" id="sender" value="{{ old('sender', $mail->sender) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('sender') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('sender')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="subject" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Perihal / Hal Surat <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject', $mail->subject) }}" required
                            class="w-full bg-white dark:bg-slate-800 border @error('subject') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('subject')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="mail_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Tanggal Surat <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="mail_date" id="mail_date" value="{{ old('mail_date', \Carbon\Carbon::parse($mail->mail_date)->format('Y-m-d')) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('mail_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('mail_date')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="received_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Tanggal Diterima <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="received_date" id="received_date" value="{{ old('received_date', \Carbon\Carbon::parse($mail->received_date)->format('Y-m-d')) }}" required
                                class="w-full bg-white dark:bg-slate-800 border @error('received_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('received_date')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Ganti Berkas Scan (Opsional - Kosongkan jika tetap memakai scan lama)
                        </label>
                        @if($mail->file_path)
                            <div class="mb-2 p-3 bg-slate-50 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
                                <span class="text-slate-600 dark:text-slate-300 font-medium">Pindaian surat saat ini tersimpan di server</span>
                                <a href="{{ route('arsip.incoming.download', $mail->id) }}" class="text-blue-600 dark:text-blue-400 font-bold hover:underline">Unduh Berkas Lama</a>
                            </div>
                        @endif
                        <input type="file" name="file"
                            class="w-full bg-white dark:bg-slate-800 border @error('file') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2 px-3 text-xs text-slate-600 dark:text-slate-300 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-700 file:text-slate-700 dark:file:text-slate-200 hover:file:bg-slate-200">
                        @error('file')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Ringkasan Isi / Catatan Disposisi
                        </label>
                        <textarea name="description" id="description" rows="3"
                            class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">{{ old('description', $mail->description) }}</textarea>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('arsip.incoming.index') }}"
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
