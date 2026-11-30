{{-- 
    View: app\Modules\Library\Views\borrowings\index.blade.php
    Purpose: Listing page for borrowings in the Library module (table, search, pagination and row actions).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Library/Controllers.
--}}
@extends('layouts.app')
@section('title', 'Transaksi Peminjaman - Modul Perpustakaan')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    {{-- Container Utama --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Header Atas (Judul Utama & Breadcrumb) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Peminjaman Buku</h1>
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
                    Peminjaman Buku
                </span>
            </div>
        </div>

        {{-- Card Container --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300 animate-fade-in">

            {{-- Card Header --}}
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    {{-- Ikon Box --}}
                    <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                        :class="accentClasses[accentColor].activeBg">
                        <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Log Peminjaman &amp; Pengembalian Buku
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Monitoring masa pinjam, denda keterlambatan, dan status pengembalian siswa.
                        </p>
                    </div>
                </div>

                {{-- Action Button --}}
                <div class="flex items-center gap-2.5">
                    @if(in_array(session('role'), ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Pustakawan', 'Admin', 'Owner', 'Yayasan']))
                        <a href="{{ route('library.borrowings.create') }}"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                            :class="accentClasses[accentColor].bg">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                            </svg>
                            <span>Tambah Pinjaman</span>
                        </a>
                    @endif

                    {{-- Cetak PDF --}}
                    <a href="{{ route('export.pdf.universal', ['model' => 'LibraryBorrowing']) }}" data-queue-export="true" data-export-title="Rekapitulasi Peminjaman Buku (PDF)"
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
                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                <form method="GET" action="{{ route('library.borrowings.index') }}">
                    <div class="flex flex-col md:flex-row gap-3 items-end">
                        <div class="relative w-full md:max-w-xs">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 dark:text-slate-500">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.604 10.604Z" />
                                </svg>
                            </span>
                            <input type="text" name="borrow_search" value="{{ request('borrow_search') }}"
                                placeholder="Cari nama peminjam / judul buku..."
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 pl-9 pr-4 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                        </div>
                        <div class="w-full md:w-48">
                            <select name="borrow_status" class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 px-3 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all font-semibold">
                                <option value="">Semua Status</option>
                                <option value="borrowed" @selected(request('borrow_status') == 'borrowed')>Sedang Dipinjam</option>
                                <option value="returned" @selected(request('borrow_status') == 'returned')>Sudah Dikembalikan</option>
                                <option value="overdue" @selected(request('borrow_status') == 'overdue')>Terlambat (Overdue)</option>
                            </select>
                        </div>
                        <button type="submit"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl transition">
                            Filter
                        </button>
                        @if(request('borrow_search') || request('borrow_status'))
                            <a href="{{ route('library.borrowings.index') }}"
                                class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Tabel Data --}}
            <div class="overflow-x-auto">
                {{-- Data table: one row is rendered for each record. --}}
                <table class="w-full text-left border-collapse">
                    {{-- Table header: column titles. --}}
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Peminjam</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Buku yang Dipinjam</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Tgl Pinjam</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Jatuh Tempo</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">Tgl Kembali</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">Status</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">Action</th>
                        </tr>
                    </thead>
                    {{-- Table body: rows are generated from the collection passed by the controller. --}}
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                        @forelse($borrowings as $log)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900 dark:text-white text-xs sm:text-sm">{{ $log->member->name ?? 'Pengguna Dihapus' }}</div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">{{ $log->member->phone ?? $log->member->email ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200 text-xs">{{ $log->book->title ?? 'Buku Tidak Diketahui' }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono mt-0.5">Rak: {{ $log->book->location_rack ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($log->borrow_date)->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3.5 text-xs font-bold {{ $log->status === 'overdue' ? 'text-rose-600' : 'text-slate-700 dark:text-slate-300' }}">
                                    {{ \Carbon\Carbon::parse($log->due_date)->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-400">
                                    {{ $log->return_date ? \Carbon\Carbon::parse($log->return_date)->translatedFormat('d M Y') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if($log->status === 'returned')
                                        <span class="inline-flex items-center bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wide uppercase">Dikembalikan</span>
                                    @elseif($log->status === 'overdue')
                                        <div class="inline-flex flex-col items-center">
                                            <span class="inline-flex items-center bg-rose-100 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 px-2.5 py-0.5 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wide uppercase">
                                                Overdue
                                            </span>
                                            @if($log->fine_amount > 0)
                                                <span class="text-[10px] text-rose-600 font-extrabold mt-0.5">
                                                    Rp {{ number_format($log->fine_amount, 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-flex items-center bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wide uppercase">Dipinjam</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                        @if($log->status !== 'returned' && in_array(session('role'), ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Pustakawan', 'Admin', 'Owner', 'Yayasan'], true))
                                            @php
                                                $waBorrDigits = preg_replace('/[^0-9]/', '', (string) ($log->member->phone ?? ''));
                                                if (str_starts_with($waBorrDigits, '0')) {
                                                    $waBorrDigits = '62' . substr($waBorrDigits, 1);
                                                }
                                                $waBorrText = "Halo " . ($log->member->name ?? 'Anggota') . ", pengingat dari Perpustakaan: buku *" . ($log->book->title ?? 'Buku') . "* jatuh tempo " . \Carbon\Carbon::parse($log->due_date)->translatedFormat('d M Y') . ". Mohon segera dikembalikan ya.";
                                                $waBorrHref = $waBorrDigits !== ''
                                                    ? ('https://wa.me/' . $waBorrDigits . '?text=' . rawurlencode($waBorrText))
                                                    : ('https://wa.me/?text=' . rawurlencode($waBorrText));
                                            @endphp
                                            {{-- C1: 1-Klik Kembalikan Sekarang --}}
                                            <form action="{{ route('library.borrowings.return', $log->id) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Kembalikan buku {{ addslashes($log->book->title ?? '') }} sekarang (tanggal hari ini)?')">
                                                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                                @csrf
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition shadow-sm active:scale-95"
                                                    title="1-Klik Kembalikan Buku Hari Ini">
                                                    Kembalikan
                                                </button>
                                            </form>
                                            <a href="{{ $waBorrHref }}" target="_blank" rel="noopener noreferrer"
                                                class="px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold transition"
                                                title="Ingatkan Peminjam via WhatsApp">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                            <a href="{{ route('library.borrowings.return-form', $log->id) }}"
                                                class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300 text-[11px] font-semibold transition"
                                                title="Form Detail & Denda Khusus">
                                                Detail
                                            </a>
                                        @else
                                            <span class="text-slate-400 text-xs italic">Selesai</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        {{-- Empty state: shown when there are no records to display. --}}
                        @empty
                            <tr><td colspan="7" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">Belum ada catatan transaksi peminjaman.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Footer Pagination --}}
        <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
            <div class="text-center sm:text-left">
                Menampilkan
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $borrowings->firstItem() ?? 0 }}</span>
                -
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $borrowings->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $borrowings->total() ?? 0 }}</span>
                data
            </div>
            <div class="w-full sm:w-auto flex justify-center sm:justify-end dark:text-slate-300">
                {{ $borrowings->appends(['borrow_search' => request('borrow_search'), 'borrow_status' => request('borrow_status')])->links() }}
            </div>
        </div>

    </div>

@endsection
