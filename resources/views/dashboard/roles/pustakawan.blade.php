{{--
    Librarian Dashboard (Manajemen Perpustakaan)
    Purpose: Operational dashboard for librarians to monitor book inventory, copy availability,
             active/overdue loans, accumulated fines, recent borrowing transactions, and category counts.
    Key variables:
      - $school               (object|null): Current school info ($school->name).
      - $todayStaffAttendance (object|null): Today's librarian check-in record if already checked in.
      - $totalTitles          (int):         Total distinct book titles in catalog.
      - $totalCopies          (int):         Total physical copies across all books.
      - $availableCopies      (int):         Copies currently available on shelves.
      - $borrowedCount        (int):         Active borrowed copies count.
      - $overdueCount         (int):         Overdue borrowing transactions count.
      - $totalFines           (int|float):   Accumulated late-return fines (IDR).
      - $recentBorrowings     (iterable):    Recent circulation transactions with status & member phone.
      - $categories           (iterable):    Book categories with books_count property.
    Main user actions:
      - Submit daily staff check-in, create a new loan, or open the full book catalog.
      - Mark an active/overdue loan as returned in 1 click or send a WhatsApp due-date reminder.
      - Manage circulation records or book shelf categories.
--}}
@php
    // Guard against division by zero when calculating the percentage of available book copies.
    $safeCopies = max(1, (int) ($totalCopies ?? 0));
    $availablePct = round(((int) ($availableCopies ?? 0)) / $safeCopies * 100);
@endphp

<div class="space-y-6">
    {{-- Page Header & Primary Librarian Actions --}}
    <div class="animate-entrance stagger-1 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold transition-colors"
                    :class="accentClasses[accentColor].badge">
                    <x-heroicon-o-book-open class="w-3.5 h-3.5" />
                    Manajemen Perpustakaan
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    {{ $school->name ?? 'Sekolah' }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                Sirkulasi Pustaka &amp; Katalog Koleksi Buku
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Pemantauan peminjaman eksemplar aktif, pengembalian jatuh tempo, serta inventaris katalog literasi sekolah.
            </p>
        </div>

        {{-- Staff Check-In Status / Button & Library Quick Actions --}}
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($todayStaffAttendance))
                <span class="btn-accent-soft inline-flex items-center gap-1.5 px-3 py-2.5 rounded-xl text-xs font-bold shadow-xs" :class="accentClasses[accentColor].softBtn">
                    <span class="w-2 h-2 rounded-full" :class="accentClasses[accentColor].bg"></span>
                    Hadir &bull; {{ $todayStaffAttendance->check_in_time ? substr((string) $todayStaffAttendance->check_in_time, 0, 5) : 'Tercatat' }}
                </span>
            @else
                <form action="{{ route('staff-attendances.self-checkin') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="btn-accent inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition active:scale-95" :class="accentClasses[accentColor].solidBtn">
                        <x-heroicon-o-finger-print class="w-4 h-4" />
                        Check-In
                    </button>
                </form>
            @endif
            <a href="{{ route('library.borrowings.create') }}" class="btn-accent inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-white text-xs font-bold shadow-sm transition"
                :class="accentClasses[accentColor].bg">
                <x-heroicon-o-arrows-right-left class="w-4 h-4" />
                + Catat Pinjaman
            </a>
            <a href="{{ route('library.books.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                <span :class="accentClasses[accentColor].text"><x-heroicon-o-bookmark-square class="w-4 h-4" /></span>
                Katalog Buku
            </a>
        </div>
    </div>

    {{-- Library KPI Summary Cards (4 Metrics) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- KPI 1: Book Titles & Total Copies --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Koleksi Judul Buku</p>
                <h2 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-1">{{ number_format($totalTitles ?? 0) }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ number_format($totalCopies ?? 0) }} total eksemplar</p>
            </div>
            <div class="w-11 h-11 rounded-xl flex items-center justify-center transition-colors" :class="accentClasses[accentColor].softBtn">
                <x-heroicon-o-book-open class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 2: Available Copies & Availability Percentage --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Eksemplar Tersedia</p>
                <h2 class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($availableCopies ?? 0) }}</h2>
                <p class="text-[11px] text-emerald-600 mt-0.5">{{ $availablePct }}% siap dipinjam di rak</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <x-heroicon-o-check-circle class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 3: Active Borrowed & Overdue Counts --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Sedang Dipinjam</p>
                <h2 class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ number_format($borrowedCount ?? 0) }}</h2>
                <p class="text-[11px] text-rose-600 mt-0.5">{{ number_format($overdueCount ?? 0) }} melewati jatuh tempo</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <x-heroicon-o-clock class="w-6 h-6" />
            </div>
        </div>

        {{-- KPI 4: Accumulated Late-Return Fines --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Akumulasi Denda</p>
                <h2 class="text-xl font-extrabold text-rose-600 dark:text-rose-400 mt-1">Rp {{ number_format($totalFines ?? 0, 0, ',', '.') }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Keterlambatan pengembalian</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                <x-heroicon-o-exclamation-triangle class="w-6 h-6" />
            </div>
        </div>
    </div>

    {{-- Main Two-Column Content Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column (2/3 width): Recent Book Circulation Table --}}
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Sirkulasi Peminjaman Terkini</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Daftar transaksi peminjaman dan pengembalian oleh anggota pustaka.</p>
                </div>
                <a href="{{ route('library.borrowings.index') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                    Kelola Sirkulasi
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-slate-400 border-b border-slate-100 dark:border-slate-800 uppercase">
                            <th class="pb-2.5">Judul Buku</th>
                            <th class="pb-2.5">Peminjam</th>
                            <th class="pb-2.5">Jatuh Tempo</th>
                            <th class="pb-2.5">Status</th>
                            <th class="pb-2.5 text-right">Aksi 1-Klik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentBorrowings ?? [] as $trx)
                            @php
                                // Determine transaction status flags and normalize member phone number into Indonesian WhatsApp format (62...).
                                $isReturned = ($trx->status ?? '') === 'returned';
                                $isOverdue = ($trx->status ?? '') === 'overdue';
                                $waLibDigits = preg_replace('/[^0-9]/', '', (string) ($trx->member_phone ?? ''));
                                if (str_starts_with($waLibDigits, '0')) {
                                    $waLibDigits = '62' . substr($waLibDigits, 1);
                                }
                                $dueStr = $trx->due_date ? \Carbon\Carbon::parse($trx->due_date)->format('d M Y') : '-';
                                $waLibMsg = "Halo {$trx->member_name}, pengingat dari Perpustakaan " . ($school->name ?? 'Sekolah') . ": buku *{$trx->book_title}* jatuh tempo pada {$dueStr}. Mohon segera dikembalikan ya. Terima kasih.";
                                $waLibHref = $waLibDigits !== ''
                                    ? ('https://wa.me/' . $waLibDigits . '?text=' . rawurlencode($waLibMsg))
                                    : ('https://wa.me/?text=' . rawurlencode($waLibMsg));
                            @endphp
                            <tr>
                                <td class="py-3 font-bold text-slate-900 dark:text-white">{{ $trx->book_title }}</td>
                                <td class="py-3 text-slate-600 dark:text-slate-300">{{ $trx->member_name }}</td>
                                <td class="py-3 text-slate-500 dark:text-slate-400">
                                    {{ $dueStr }}
                                </td>
                                <td class="py-3">
                                    @if($isReturned)
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">Kembali</span>
                                    @elseif($isOverdue)
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300">Terlambat</span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300">Dipinjam</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    @if(!$isReturned && !empty($trx->id))
                                        <div class="inline-flex items-center gap-1.5">
                                            {{-- 1-Click Return Book Form --}}
                                            <form action="{{ route('library.borrowings.return', $trx->id) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Tandai buku {{ addslashes($trx->book_title ?? '') }} sudah dikembalikan hari ini?')">
                                                @csrf
                                                <button type="submit" class="btn-accent px-2 py-1 rounded-lg text-white text-[10px] font-bold transition shadow-sm" :class="accentClasses[accentColor].solidBtn">
                                                    Kembalikan
                                                </button>
                                            </form>
                                            {{-- WhatsApp Due-Date Reminder Link --}}
                                            <a href="{{ $waLibHref }}" target="_blank" rel="noopener noreferrer"
                                               title="Ingatkan Peminjam via WhatsApp"
                                               class="btn-accent-soft px-2 py-1 rounded-lg text-[10px] font-bold transition inline-flex items-center gap-1 shadow-xs"
                                               :class="accentClasses[accentColor].softBtn">
                                                <i class="fa-brands fa-whatsapp text-emerald-500"></i> WA
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            {{-- Empty State When No Circulation Transactions Exist --}}
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada catatan sirkulasi buku terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right Column (1/3 width): Collection Category Distribution Card --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Kategori Koleksi</h3>
                <a href="{{ route('library.categories.index') }}" class="link-accent text-xs font-bold hover:underline transition-colors" :class="accentClasses[accentColor].text">
                    Kelola Rak
                </a>
            </div>
            <div class="space-y-3">
                @forelse($categories ?? [] as $cat)
                    @php
                        // Calculate category share percentage capped at 100% for the progress bar width.
                        $catPct = min(100, round(((int) ($cat->books_count ?? 0)) / max(1, (int) ($totalTitles ?? 1)) * 100));
                    @endphp
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                        <div class="flex items-center justify-between text-xs mb-1.5">
                            <span class="font-bold text-slate-800 dark:text-slate-200">{{ $cat->name }}</span>
                            <span class="font-extrabold transition-colors" :class="accentClasses[accentColor].text">{{ number_format($cat->books_count ?? 0) }} judul</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-colors" :class="accentClasses[accentColor].bg" style="width: {{ max(8, $catPct) }}%"></div>
                        </div>
                    </div>
                @empty
                    {{-- Empty State When No Categories Are Registered --}}
                    <p class="text-xs text-slate-400 py-6 text-center">Belum ada kategori literasi terdaftar.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

