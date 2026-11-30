{{--
    Institution Settings & Digital Signature Page
    Purpose: Configures the school's official profile, letterhead header, logo, principal metadata, and digital e-signature for PDFs and e-reports.
    Key Variables:
      - $school: School model holding current institution profile, logo, headmaster info, and signature_path.
    Main User Actions:
      - Update school name, letterhead header, contact info, and upload a school logo.
      - Update headmaster name and NIP.
      - Draw a digital signature on the SignaturePad canvas (or clear it) and submit the form.
--}}
@extends('layouts.app')

@section('content')
    <div class="p-4 sm:p-6 lg:p-8 max-w-5xl mx-auto transition-colors duration-300">
        {{-- Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Pengaturan &amp; Legitimasi Institusi
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Konfigurasi profil sekolah, logo, kop surat resmi, dan tanda tangan digital kepala sekolah untuk dokumen E-Rapor &amp; PDF.
                </p>
            </div>

            <div class="flex items-center gap-1.5 text-xs font-medium text-slate-400 dark:text-slate-500">
                <a href="{{ route('dashboard') }}" class="transition" :class="accentClasses[accentColor].hoverText">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Pengaturan Institusi
                </span>
            </div>
        </div>

        {{-- Institution Identity & E-Signature Form Card --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-slate-200/80 dark:border-slate-700 overflow-hidden">
            <div class="p-6">
                <form action="{{ route('settings.signature.save') }}" method="POST" id="signature-form" enctype="multipart/form-data">
                    @csrf

                    {{-- Section 1: Institution Profile & Contact Details --}}
                    <h3 class="text-md font-bold text-slate-800 dark:text-white mb-4 border-b border-slate-100 dark:border-slate-700 pb-2">
                        Informasi &amp; Kontak Lembaga
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Teks Kepala Dinas / Yayasan (Baris Atas Kop Surat)
                            </label>
                            <input type="text" name="government_header" value="{{ old('government_header', $school->government_header ?? '') }}"
                                placeholder="PEMERINTAH PROVINSI / YAYASAN PENDIDIKAN"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Nama Institusi Terdaftar <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="name" value="{{ old('name', $school->name ?? '') }}" required
                                placeholder="SMA Nusantara Community"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Lambang / Logo Sekolah
                            </label>
                            <input type="file" name="logo" accept="image/png, image/jpeg, image/jpg"
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold transition-colors"
                                :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text">
                            @if(!empty($school->logo))
                                <div class="mt-2 text-xs text-emerald-600 dark:text-emerald-400 flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Logo sudah diunggah
                                </div>
                            @else
                                <div class="mt-2 text-xs text-slate-400">
                                    Rekomendasi ukuran: 250x250px persegi. Digunakan untuk Kop Surat dokumen PDF &amp; E-Rapor.
                                </div>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Alamat Surat Elektronik (Email)
                            </label>
                            <input type="email" name="email" value="{{ old('email', $school->email ?? '') }}"
                                placeholder="info@sekolah.sch.id"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Alamat Fisik Institusi
                            </label>
                            <textarea name="address" rows="2" placeholder="Jl. Pendidikan Raya No. 1..."
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">{{ old('address', $school->address ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Nomor Telepon / WhatsApp
                            </label>
                            <input type="text" name="phone" value="{{ old('phone', $school->phone ?? '') }}"
                                placeholder="021-555-0100"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Kode Pos
                            </label>
                            <input type="text" name="postal_code" value="{{ old('postal_code', $school->postal_code ?? '') }}"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                    </div>

                    {{-- Section 2: Principal Leadership Details --}}
                    <h3 class="text-md font-bold text-slate-800 dark:text-white mt-8 mb-4 border-b border-slate-100 dark:border-slate-700 pb-2">
                        Identifikasi Pimpinan
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Nama Pejabat Kepala Sekolah <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="headmaster_name"
                                value="{{ old('headmaster_name', $school->headmaster_name ?? '') }}" required
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">
                                Nomor Induk Pegawai (NIP)
                            </label>
                            <input type="text" name="headmaster_nip"
                                value="{{ old('headmaster_nip', $school->headmaster_nip ?? '') }}"
                                class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-700 dark:text-white transition-colors"
                                :class="accentClasses[accentColor].focus">
                        </div>
                    </div>

                    {{-- Section 3: Digital E-Signature Drawing Canvas --}}
                    <div class="mb-4">
                        <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2 border-b border-slate-100 dark:border-slate-700 pb-2">
                            Kanvas Tanda Tangan Digital (E-Signature)
                        </label>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                            Gambar tanda tangan Anda pada kotak di bawah menggunakan mouse atau layar sentuh. Tanda tangan ini akan dicetak otomatis pada E-Rapor PDF dan Laporan Eksekutif.
                        </p>
                    </div>

                    <div class="border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-xl bg-slate-50 dark:bg-slate-900 p-4 mb-4 flex flex-col items-center justify-center">
                        <div class="max-w-full overflow-x-auto" style="background: white; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                            <canvas id="signature-pad" class="signature-pad" width="600" height="220"
                                style="touch-action: none; display: block;"></canvas>
                        </div>

                        <div class="flex gap-4 mt-4">
                            <button type="button" id="clear-btn"
                                class="px-4 py-2 bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 rounded-xl text-xs font-semibold hover:bg-rose-200 dark:hover:bg-rose-900/60 transition-colors">
                                Bersihkan Kanvas
                            </button>
                        </div>
                    </div>

                    {{-- Hidden Base64 Input Populated on Save --}}
                    <input type="hidden" name="signature_base64" id="signature_base64">

                    {{-- Active Saved Signature Preview --}}
                    @if(!empty($school->signature_path))
                        <div class="mt-6 p-4 rounded-xl border flex items-center gap-4"
                            :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].border">
                            <div class="w-14 h-14 bg-white dark:bg-slate-800 rounded-full flex items-center justify-center shadow-sm shrink-0">
                                <svg class="w-7 h-7" :class="accentClasses[accentColor].text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm text-slate-800 dark:text-white">Tanda Tangan Aktif (Akan Dicetak di PDF)</h4>
                                <img src="{{ asset('storage/' . $school->signature_path) }}" alt="Tanda Tangan Kepala Sekolah"
                                    class="h-16 mt-2 filter drop-shadow opacity-90 mix-blend-multiply dark:mix-blend-normal dark:bg-white rounded px-2">
                            </div>
                        </div>
                    @endif

                    {{-- Form Submit Button --}}
                    <div class="mt-8 pt-6 border-t border-slate-100 dark:border-slate-700 flex justify-end">
                        <button type="button" id="save-btn"
                            class="px-7 py-3 bg-gradient-to-r text-white rounded-xl text-sm font-bold shadow-md hover:scale-[1.02] transition-all"
                            :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
                            Simpan Identitas &amp; Tanda Tangan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- SignaturePad Library CDN & Canvas Event Handler Script --}}
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
    <script>
        // Initialize the digital signature pad once the DOM is ready
        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('signature-pad');
            // Create SignaturePad with transparent background and dark slate ink
            const signaturePad = new SignaturePad(canvas, {
                backgroundColor: 'rgba(255, 255, 255, 0)',
                penColor: 'rgb(15, 23, 42)'
            });

            // Reset the drawing canvas when the Clear button is clicked
            document.getElementById('clear-btn').addEventListener('click', function () {
                signaturePad.clear();
            });

            // Export canvas strokes as PNG base64 (if drawn) and submit the settings form
            document.getElementById('save-btn').addEventListener('click', function () {
                if (!signaturePad.isEmpty()) {
                    document.getElementById('signature_base64').value = signaturePad.toDataURL('image/png');
                }
                document.getElementById('signature-form').submit();
            });
        });
    </script>
@endsection
