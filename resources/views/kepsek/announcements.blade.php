{{--
    Page: Principal Internal School Announcements
    Purpose: Allows the school principal (Kepala Sekolah) to publish internal announcements targeted at all school members,
             staff only, or students & parents, copy/share announcements to WhatsApp, and manage existing announcement history.
    Key Variables:
      - `$school`: Current School model (`name`).
      - `$announcements`: Paginated collection of announcements (`id`, `title`, `target_audience`, `is_active`, `content`, `created_at`).
      - `session('wa_announcement_card')`: Flash payload (`message`, `wa_url`) shown immediately after creating a new announcement.
    User Actions:
      - Create and broadcast a new announcement (`school.announcements.store`).
      - Copy pre-formatted WhatsApp text or open WhatsApp share link.
      - Toggle active visibility (`school.announcements.toggle`) or delete an announcement (`school.announcements.destroy`).
--}}
@extends('layouts.app')

@section('content')
    {{-- Main Page Container with Alpine.js Clipboard State for WhatsApp Text Copying --}}
    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-5xl mx-auto" x-data="{
                copied: false,
                copyMsg(txt) {
                    navigator.clipboard?.writeText(txt).then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2500);
                    });
                }
             }">

        {{-- Top Header (Page Title & Right-Aligned Breadcrumb) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Pengumuman Internal Sekolah</h1>
            </div>

            {{-- Breadcrumb Navigation --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">Pengumuman Sekolah</span>
            </div>
        </div>

        {{-- Top Page Banner Card --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                     :class="accentClasses[accentColor].activeBg">
                    <i class="fa-solid fa-bullhorn text-lg" :class="accentClasses[accentColor].text"></i>
                </div>
                <div>
                    <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                        Siaran Pengumuman Internal
                    </h2>
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                        Siarkan informasi resmi khusus untuk guru, staf, siswa, dan orang tua di
                        <strong class="text-slate-700 dark:text-slate-200">{{ $school->name }}</strong>.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center justify-center gap-2 px-4 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-sm transition whitespace-nowrap">
                    &larr; Kembali ke Dashboard
                </a>
            </div>
        </div>

        {{-- Flash Card: Ready-to-Share WhatsApp Announcement Preview --}}
        @if(session('wa_announcement_card'))
            @php $waCard = session('wa_announcement_card'); @endphp
            <div
                class="bg-emerald-50/80 dark:bg-emerald-950/30 border-2 border-emerald-300 dark:border-emerald-800 rounded-2xl p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-emerald-900 dark:text-emerald-200">Siap Dibagikan ke Grup
                            WhatsApp Sekolah / Wali Murid</h3>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400">Pengumuman sudah aktif di dashboard warga
                            sekolah. Anda juga bisa langsung meneruskannya ke grup WA:</p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="copyMsg(@js($waCard['message']))"
                            class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white text-xs font-bold transition">
                            <span x-text="copied ? 'Tersalin!' : 'Salin Teks WA'"></span>
                        </button>
                        <a href="{{ $waCard['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500 text-white text-xs font-bold transition">
                            <i class="fa-brands fa-whatsapp mr-1"></i> Bagikan via WA
                        </a>
                    </div>
                </div>
                <pre
                    class="p-3 rounded-xl bg-slate-900 text-slate-100 text-[11px] font-mono whitespace-pre-wrap">{{ $waCard['message'] }}</pre>
            </div>
        @endif

        {{-- 1-Click Create New Announcement Form --}}
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-bullhorn" :class="accentClasses[accentColor].text"></i>
                Buat Pengumuman Baru
            </h2>
            <form action="{{ route('school.announcements.store') }}" method="POST" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Judul Pengumuman
                            *</label>
                        <input type="text" name="title" required
                            placeholder="Contoh: Jadwal Penilaian Akhir Semester & Pembagian Rapor"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2"
                            :class="accentClasses[accentColor].focus">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Target Penerima
                            *</label>
                        <select name="target_audience"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2"
                            :class="accentClasses[accentColor].focus">
                            <option value="all">Semua Warga Sekolah</option>
                            <option value="staff">Khusus Guru &amp; Staf</option>
                            <option value="students_parents">Khusus Siswa &amp; Orang Tua</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">Isi Pengumuman
                        *</label>
                    <textarea name="content" rows="3" required
                        placeholder="Tuliskan informasi resmi yang jelas untuk warga sekolah..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs sm:text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 leading-relaxed"
                        :class="accentClasses[accentColor].focus"></textarea>
                </div>

                {{-- Informational Callout Explaining WhatsApp Auto-Formatting --}}
                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 text-xs text-slate-600 dark:text-slate-300 flex items-start gap-2.5">
                    <i class="fa-brands fa-whatsapp text-emerald-600 dark:text-emerald-400 text-base mt-0.5"></i>
                    <div>
                        <span class="font-bold text-slate-800 dark:text-slate-100">Siap Dibagikan ke Grup WhatsApp</span>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                            Setelah pengumuman diterbitkan, informasi langsung tampil di dashboard warga sekolah dan sistem otomatis menyiapkan teks rapi siap salin atau bagikan ke grup WhatsApp sekolah.
                        </p>
                    </div>
                </div>

                {{-- Visibility Checkbox & Form Submit Button --}}
                <div class="flex items-center justify-between pt-2">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded" :class="accentClasses[accentColor].text">
                        Tampilkan segera di dashboard penerima
                    </label>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold shadow-md transition"
                        :class="accentClasses[accentColor].bg">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Siarkan Pengumuman
                    </button>
                </div>
            </form>
        </div>

        {{-- School Announcements History List --}}
        <div
            class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-sm">
            <div class="p-5 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Riwayat Pengumuman {{ $school->name }}
                </h3>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($announcements as $item)
                    @php
                        // Map target_audience enum to [label, Tailwind badge classes]
                        $audBadge = match ($item->target_audience ?? 'all') {
                            'staff' => ['Guru & Staf', 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300'],
                            'students_parents' => ['Siswa & Ortu', 'bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300'],
                            default => ['Semua Warga', ''],
                        };
                    @endphp
                    <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        <div class="space-y-1.5 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $item->title }}</h4>
                                <span
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors"
                                    :class="{{ ($item->target_audience ?? 'all') === 'all' ? 'true' : 'false' }} ? accentClasses[accentColor].badge : '{{ $audBadge[1] }} border border-transparent'">
                                    {{ $audBadge[0] }}
                                </span>
                                <span
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/60' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200/60 dark:border-slate-700/60' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Disembunyikan' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 dark:text-slate-300 whitespace-pre-line">{{ $item->content }}</p>
                            <p class="text-[11px] text-slate-400">{{ $item->created_at?->translatedFormat('d M Y H:i') }}</p>
                        </div>

                        {{-- Row Actions: Toggle Visibility & Delete --}}
                        <div class="flex items-center gap-2 shrink-0">
                            <form action="{{ route('school.announcements.toggle', $item->id) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                    {{ $item->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                </button>
                            </form>
                            <form action="{{ route('school.announcements.destroy', $item->id) }}" method="POST"
                                onsubmit="return confirm('Hapus pengumuman ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-xs font-bold hover:bg-rose-100 dark:hover:bg-rose-900/40 border border-rose-200/60 dark:border-rose-800/60 transition">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    {{-- Empty State when no announcements exist yet --}}
                    <div class="p-10 text-center text-xs text-slate-400">Belum ada pengumuman internal untuk sekolah ini.</div>
                @endforelse
            </div>

            {{-- Pagination Links --}}
            @if($announcements->hasPages())
                <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $announcements->links() }}</div>
            @endif
        </div>
    </div>
@endsection