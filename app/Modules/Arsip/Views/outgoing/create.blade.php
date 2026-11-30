{{--
    Create Outgoing Mail View (Arsip Module)
    Purpose: Provides a form to record a new official outgoing school letter/mail into the digital archive agenda.
    Key Variables: Relies on `old()` helper for validation repopulation, `$errors` bag for field errors, and the `arsip.outgoing.next-number` JSON route.
    Main User Actions: Auto-generate the next sequential mail number, enter recipient, subject, date, and notes, optionally upload a scanned file (PDF/JPG/PNG up to 10MB), and submit or cancel.
--}}
@extends('layouts.app')

@section('content')
    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Catat Surat Keluar</h1>
            </div>
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('arsip.outgoing.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Surat Keluar</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Catat</span>
            </div>
        </div>

        {{-- Outgoing Mail Creation Form Card --}}
        <div class="max-w-4xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden animate-fade-in">
            <form action="{{ route('arsip.outgoing.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="p-6 space-y-5">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-2">Informasi Agenda Surat Keluar</h3>

                    {{-- Mail Number (with 1-Click Auto-Generator) & Recipient Row --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <label for="mail_number" class="block text-sm font-semibold text-slate-700 dark:text-slate-300">
                                    Nomor Surat <span class="text-red-500">*</span>
                                </label>
                                <button type="button" id="btn-auto-mail-number"
                                    onclick="window.generateNextOutgoingMailNumber && window.generateNextOutgoingMailNumber()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800 hover:bg-teal-100 text-[11px] font-bold transition active:scale-95">
                                    <x-heroicon-o-sparkles class="w-3.5 h-3.5" />
                                    <span>1-Klik Auto-Nomor</span>
                                </button>
                            </div>
                            <input type="text" name="mail_number" id="mail_number" value="{{ old('mail_number') }}" required placeholder="Contoh: 421/001/SEK/XI/2026"
                                class="w-full bg-white dark:bg-slate-800 border @error('mail_number') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('mail_number')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="recipient" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Tujuan / Penerima <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="recipient" id="recipient" value="{{ old('recipient') }}" required placeholder="Contoh: Orang Tua / Wali Siswa Kelas XII"
                                class="w-full bg-white dark:bg-slate-800 border @error('recipient') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            @error('recipient')
                                <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Mail Subject Field --}}
                    <div>
                        <label for="subject" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Perihal / Hal Surat <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="subject" id="subject" value="{{ old('subject') }}" required placeholder="Contoh: Pemberitahuan Pelaksanaan Asesmen Akhir Semester"
                            class="w-full bg-white dark:bg-slate-800 border @error('subject') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('subject')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Mail Date Field (Defaults to Today) --}}
                    <div>
                        <label for="mail_date" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Tanggal Surat <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="mail_date" id="mail_date" value="{{ old('mail_date', date('Y-m-d')) }}" required
                            class="w-full bg-white dark:bg-slate-800 border @error('mail_date') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                        @error('mail_date')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Optional Scanned Document Upload Field --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            File Scan / Salinan Surat Keluar (PDF, JPG, PNG - Maksimal 10MB)
                        </label>
                        <input type="file" name="file"
                            class="w-full bg-white dark:bg-slate-800 border @error('file') border-red-400 @else border-slate-200 dark:border-slate-700 @enderror rounded-xl py-2 px-3 text-xs text-slate-600 dark:text-slate-300 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 dark:file:bg-slate-700 file:text-slate-700 dark:file:text-slate-200 hover:file:bg-slate-200">
                        @error('file')
                            <p class="mt-1.5 text-xs text-red-500 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Additional Notes / Attachment Description --}}
                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2">
                            Keterangan / Lampiran Lain
                        </label>
                        <textarea name="description" id="description" rows="3" placeholder="Catatan perihal lampiran atau tindak lanjut..."
                            class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">{{ old('description') }}</textarea>
                    </div>
                </div>

                {{-- Form Action Buttons --}}
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end gap-3">
                    <a href="{{ route('arsip.outgoing.index') }}"
                        class="px-4 py-2 border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 text-xs sm:text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-95 transition-all">
                        Batal
                    </a>
                    <button type="submit"
                        class="px-5 py-2 text-white text-xs sm:text-sm font-semibold rounded-xl transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        Simpan Surat Keluar
                    </button>
                </div>
            </form>
        </div>

    </div>

    {{-- Client-Side Script: 1-Click Sequential Mail Number Generator --}}
    <script>
        // Fetches the next available outgoing mail number based on the selected mail_date
        window.generateNextOutgoingMailNumber = async function () {
            const btn = document.getElementById('btn-auto-mail-number');
            const input = document.getElementById('mail_number');
            const dateInput = document.getElementById('mail_date');
            if (!input) return;

            // Save original button markup and switch button into a loading state
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Membuat...';
            }
            try {
                // Append selected mail_date as query parameter so the server formats the month/year segment accurately
                const params = new URLSearchParams();
                if (dateInput && dateInput.value) params.set('mail_date', dateInput.value);
                const resp = await fetch('{{ route('arsip.outgoing.next-number') }}?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                // Populate the mail_number input and focus it when the response succeeds
                if (resp.ok) {
                    const data = await resp.json();
                    if (data && data.mail_number) {
                        input.value = data.mail_number;
                        input.focus();
                    }
                }
            } finally {
                // Always restore the button's interactive state and original label
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            }
        };
    </script>
@endsection
