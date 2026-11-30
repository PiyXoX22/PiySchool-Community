{{--
    Public Landing Page (PiySchool Community Edition)
    Purpose: Public-facing welcome page showcasing the school's name, live platform statistics, and core open-source modules.
    Key Variables:
      - $school: Optional School model containing the configured institution name.
      - $stats: Optional array of public counts ('students', 'teachers', 'classrooms', 'books').
      - session('logged_in'): Determines whether primary CTA links to the dashboard or login page.
    Main User Actions:
      - Switch UI language via the public language switcher.
      - Navigate to the school login portal or authenticated dashboard.
      - Review live school statistics and core feature highlights.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    {{-- Page Metadata, Favicons, Fonts & Tailwind CDN Configuration --}}
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $school?->name ? $school->name . ' — ' : '' }}PiySchool Community Edition</title>
    <meta name="description" content="PiySchool Community Edition v1.0 — Sistem Informasi Sekolah Open Source (AGPL-3.0) Single-School self-hosted untuk Akademik, Presensi Token, E-Rapor PDF, Perpustakaan, dan Arsip TU.">
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Configure Tailwind CDN with class-based dark mode and Outfit as the default sans font
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased flex flex-col">

    {{-- Top Sticky Navigation Bar --}}
    <header class="bg-white/90 backdrop-blur border-b border-slate-200 sticky top-0 z-30">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo.png') }}" alt="Logo PiySchool" class="w-9 h-9 object-contain rounded-xl">
                <div>
                    <span class="block font-extrabold text-base tracking-tight leading-none text-slate-900">PiySchool</span>
                    <span class="block text-[11px] font-semibold text-blue-600">Community Edition v1.0</span>
                </div>
            </a>

            {{-- Language Switcher & Primary Auth Action --}}
            <div class="flex items-center gap-3">
                @include('partials.language_switcher', ['variant' => 'public'])
                @if(session('logged_in'))
                    <a href="{{ route('dashboard') }}"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                        {{ __('Buka Dashboard') }}
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                        {{ __('Masuk Portal') }}
                    </a>
                @endif
            </div>
        </div>
    </header>

    {{-- Main Content Area --}}
    <main class="flex-1">
        {{-- Hero Section & Conditional Live Statistics --}}
        <section class="py-16 sm:py-24 px-4 sm:px-6">
            <div class="max-w-5xl mx-auto text-center">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-xs font-bold mb-6">
                    <span>Open Source • Lisensi AGPL-3.0 • Single-School Self-Hosted</span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                    {{ $school?->name ?? 'PiySchool Community Edition' }}
                </h1>
                <p class="mt-4 text-base sm:text-lg text-slate-600 max-w-2xl mx-auto leading-relaxed">
                    Sistem informasi sekolah terbuka dan gratis untuk pengelolaan akademik, presensi token 6 karakter,
                    penilaian &amp; cetak E-Rapor PDF, perpustakaan, serta arsip &amp; persuratan Tata Usaha dalam satu aplikasi self-hosted.
                </p>

                {{-- Hero Call-to-Action Buttons --}}
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ session('logged_in') ? route('dashboard') : route('login') }}"
                        class="px-6 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-md transition">
                        {{ session('logged_in') ? 'Masuk ke Dashboard Sekolah' : 'Masuk ke Portal Sekolah' }} &rarr;
                    </a>
                    <a href="https://piyschool.com" target="_blank" rel="noopener noreferrer"
                        class="px-6 py-3.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-sm font-bold shadow-sm transition">
                        Butuh Cloud / Enterprise?
                    </a>
                </div>

                {{-- School Overview Stats Cards (Shown only when at least one metric is populated) --}}
                @if(($stats['students'] ?? 0) > 0 || ($stats['teachers'] ?? 0) > 0 || ($stats['classrooms'] ?? 0) > 0)
                    <div class="mt-12 grid grid-cols-2 sm:grid-cols-4 gap-4 max-w-3xl mx-auto">
                        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                            <span class="block text-2xl font-extrabold text-slate-900">{{ number_format($stats['students'] ?? 0) }}</span>
                            <span class="text-xs font-medium text-slate-500">Siswa Terdaftar</span>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                            <span class="block text-2xl font-extrabold text-slate-900">{{ number_format($stats['teachers'] ?? 0) }}</span>
                            <span class="text-xs font-medium text-slate-500">Dewan Guru</span>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                            <span class="block text-2xl font-extrabold text-slate-900">{{ number_format($stats['classrooms'] ?? 0) }}</span>
                            <span class="text-xs font-medium text-slate-500">Rombongan Belajar</span>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm">
                            <span class="block text-2xl font-extrabold text-slate-900">{{ number_format($stats['books'] ?? 0) }}</span>
                            <span class="text-xs font-medium text-slate-500">Koleksi Perpustakaan</span>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- Core Community Edition Feature Modules Grid --}}
        <section class="py-12 px-4 sm:px-6 bg-white border-y border-slate-200/80">
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-10">
                    <h2 class="text-2xl font-extrabold text-slate-900">Modul Inti PiySchool Community Edition</h2>
                    <p class="text-sm text-slate-500 mt-1">Tanpa paywall, tanpa batas kuota siswa, siap dijalankan di server sekolah maupun lab SMK RPL.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <h3 class="font-bold text-slate-900 text-base">Akademik &amp; Kurikulum Lengkap</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                            Tahun Ajaran, Semester, Jurusan, Tingkat Kelas (PAUD s.d. Kuliah), Rombel, Mata Pelajaran, Jadwal Pelajaran, Data Guru, Siswa (Import Excel/CSV), dan Wali Murid.
                        </p>
                    </div>
                    <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <h3 class="font-bold text-slate-900 text-base">Presensi Token 6 Karakter</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                            Guru membuka sesi presensi dengan token 6 karakter yang berlaku terbatas, serta portal absensi mandiri untuk siswa dan rekap kehadiran guru/staf harian.
                        </p>
                    </div>
                    <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <h3 class="font-bold text-slate-900 text-base">Input Nilai &amp; Cetak E-Rapor PDF</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                            Pengolahan nilai pengetahuan &amp; keterampilan otomatis, penguncian semester oleh Kepala Sekolah, serta cetak E-Rapor PDF ber-kop surat dan tanda tangan digital (E-Signature).
                        </p>
                    </div>
                    <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <h3 class="font-bold text-slate-900 text-base">Perpustakaan Sekolah</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                            Manajemen kategori koleksi, katalog buku dengan stok eksemplar otomatis, sirkulasi peminjaman &amp; pengembalian 1-klik, dan pemantauan keterlambatan.
                        </p>
                    </div>
                    <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <h3 class="font-bold text-slate-900 text-base">Arsip Digital &amp; Persuratan TU</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                            Penyimpanan berkas SK/akreditasi terklasifikasi, buku agenda surat masuk &amp; surat keluar dengan penomoran otomatis, serta pengumuman internal sekolah.
                        </p>
                    </div>
                    <div class="p-6 rounded-2xl bg-slate-50 border border-slate-200/80">
                        <h3 class="font-bold text-slate-900 text-base">8 Role RBAC, Multi-Bahasa &amp; Dark Mode</h3>
                        <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                            Dashboard khusus Kepala Sekolah, Admin, Akademik, Guru, Siswa, Wali Murid, Pustakawan, dan Petugas Arsip dengan dukungan multibahasa dan tema warna adaptif.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    {{-- Site Footer --}}
    <footer class="py-8 px-4 sm:px-6 text-center text-xs text-slate-500">
        <p class="font-semibold text-slate-700">
            PiySchool Community Edition v1.0 &bull; Lisensi GNU AGPL-3.0
        </p>
        <p class="mt-1">
            &copy; {{ date('Y') }} PiySchool. Untuk versi Cloud &amp; Enterprise Multi-Cabang, kunjungi
            <a href="https://piyschool.com" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline font-semibold">piyschool.com</a>
            atau hubungi <a href="mailto:admin@piyschool.com" class="text-blue-600 hover:underline font-semibold">admin@piyschool.com</a>.
        </p>
    </footer>

    {{-- Client-Side Internationalization Helper Script --}}
    @include('partials.i18n_script')
</body>
</html>
