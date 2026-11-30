{{--
    Outgoing Mail Agenda Index View (Arsip Module)
    Purpose: Displays the paginated agenda list of official outgoing school letters with search, PDF export, scan downloads, and role-based actions.
    Key Variables: `$outgoingMails` (paginated LengthAwarePaginator of OutgoingMail records), `session('role')` (current user role for access control).
    Main User Actions: Search outgoing letters by number/recipient/subject, create a new outgoing mail entry, export summary to PDF, download attached scans, and edit or delete records.
--}}
@extends('layouts.app')
@section('title', 'Surat Keluar - Modul Arsip')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Surat Keluar</h1>
            </div>

            {{-- Breadcrumb --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Surat Keluar
                </span>
            </div>
        </div>

        {{-- Main Card Container --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300 animate-fade-in">

            {{-- Card Header & Primary Action Buttons --}}
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    {{-- Accent Icon Box --}}
                    <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                        :class="accentClasses[accentColor].activeBg">
                        <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Buku Agenda Surat Keluar
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Pencatatan dan arsip digital surat resmi yang diterbitkan dan dikirimkan oleh sekolah.
                        </p>
                    </div>
                </div>

                {{-- Toolbar Action Buttons (Create & Export PDF) --}}
                <div class="flex items-center gap-2.5">
                    @if(in_array(session('role'), ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Petugas Arsip', 'Admin', 'Owner', 'Yayasan']))
                        <a href="{{ route('arsip.outgoing.create') }}"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                            </svg>
                            <span>Catat Surat Keluar</span>
                        </a>
                    @endif

                    {{-- Queued PDF Export Button --}}
                    <a href="{{ route('export.pdf.universal', ['model' => 'OutgoingMail']) }}" data-queue-export="true" data-export-title="Rekapitulasi Surat Keluar (PDF)"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Cetak PDF</span>
                    </a>
                </div>
            </div>

            {{-- Search & Filter Panel --}}
            <div class="p-5 bg-slate-50/50 dark:bg-slate-800/10 border-b border-slate-100 dark:border-slate-800">
                <form method="GET" action="{{ route('arsip.outgoing.index') }}">
                    <div class="flex gap-3">
                        <div class="relative w-full max-w-xs">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 dark:text-slate-500">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.604 10.604Z" />
                                </svg>
                            </span>
                            <input type="text" name="outgoing_search" value="{{ request('outgoing_search') }}"
                                placeholder="Cari no. surat, penerima, perihal..."
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 pl-9 pr-4 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                        </div>
                        <button type="submit"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl transition">
                            Cari
                        </button>
                        @if(request('outgoing_search'))
                            <a href="{{ route('arsip.outgoing.index') }}"
                                class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Outgoing Mail Data Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">No. Surat</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Penerima Surat</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Perihal / Isi Surat</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Tgl Surat</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Berkas Scan</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($outgoingMails as $mail)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-3.5 font-bold text-slate-900 dark:text-white text-xs sm:text-sm font-mono">
                                    {{ $mail->mail_number }}
                                </td>
                                <td class="px-5 py-3.5 font-semibold text-slate-800 dark:text-slate-200 text-xs">
                                    {{ $mail->recipient }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-medium text-slate-800 dark:text-slate-200 text-xs">{{ $mail->subject }}</div>
                                    @if($mail->description)
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $mail->description }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($mail->mail_date)->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($mail->file_path)
                                        <a href="{{ route('arsip.outgoing.download', $mail->id) }}" class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 font-bold hover:underline text-xs">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Unduh Scan</span>
                                        </a>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">Tanpa lampiran</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    {{-- Role-Based Row Actions (Edit & Delete) --}}
                                    <div class="flex items-center justify-center gap-3.5 sm:gap-3">
                                        @if(in_array(session('role'), ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Petugas Arsip', 'Admin']))
                                            <a href="{{ route('arsip.outgoing.edit', $mail->id) }}"
                                                class="group p-1 text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                                                title="Edit">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2" stroke="currentColor"
                                                    class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                                </svg>
                                            </a>
                                            <form action="{{ route('arsip.outgoing.destroy', $mail->id) }}" method="POST"
                                                class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    onclick="return confirm('Hapus catatan surat keluar ini?')"
                                                    class="group p-1 text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                                    title="Hapus">
                                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                        stroke-width="2" stroke="currentColor"
                                                        class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            {{-- Empty Table State --}}
                            <tr><td colspan="6" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">Belum ada catatan surat keluar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer Summary & Pagination Links --}}
        <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
            <div class="text-center sm:text-left">
                Menampilkan
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $outgoingMails->firstItem() ?? 0 }}</span>
                -
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $outgoingMails->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $outgoingMails->total() ?? 0 }}</span>
                data
            </div>
            <div class="w-full sm:w-auto flex justify-center sm:justify-end dark:text-slate-300">
                {{ $outgoingMails->appends(['outgoing_search' => request('outgoing_search')])->links() }}
            </div>
        </div>

    </div>

@endsection
