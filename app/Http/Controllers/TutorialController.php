<?php

namespace App\Http\Controllers;

use App\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Handles interactive onboarding product tours for users across all roles.
 *
 * Tracks tour completion/reset state in both the database (users.tour_completed_at)
 * and the user's session, and provides role-specific step-by-step tour catalogs.
 */
class TutorialController extends Controller
{
    /**
     * Mark the onboarding product tour as completed for the current user.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP or AJAX request.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse JSON status for AJAX requests, or redirect back.
     */
    public function completeTour(Request $request)
    {
        // Resolve the active user from Laravel auth or fallback session user_id (bypassing school global scope).
        $user = $request->user() ?? auth('web')->user();
        if (!$user && session('user_id')) {
            $user = User::withoutGlobalScope('school')->find((int) session('user_id'));
        }

        // Persist completion timestamp to the database if the column exists.
        if ($user && Schema::hasColumn('users', 'tour_completed_at')) {
            $user->forceFill(['tour_completed_at' => now()])->save();
        }

        // Also store completion in the session for immediate UI checks.
        session(['product_tour_completed' => true]);

        // Return a JSON payload when called via JavaScript fetch/AJAX.
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'completed_at' => $user?->tour_completed_at?->toIso8601String() ?? now()->toIso8601String(),
            ]);
        }

        return back()->with('success', 'Panduan pengenalan fitur selesai.');
    }

    /**
     * Reset the onboarding product tour so the user can replay it from the dashboard.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP or AJAX request.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse JSON status for AJAX requests, or redirect to dashboard.
     */
    public function resetTour(Request $request)
    {
        // Resolve the active user from Laravel auth or fallback session user_id.
        $user = $request->user() ?? auth('web')->user();
        if (!$user && session('user_id')) {
            $user = User::withoutGlobalScope('school')->find((int) session('user_id'));
        }

        // Clear the completion timestamp in the database so the tour becomes eligible again.
        if ($user && Schema::hasColumn('users', 'tour_completed_at')) {
            $user->forceFill(['tour_completed_at' => null])->save();
        }

        // Clear the session flag and flash a trigger to force-start the tour on the next page load.
        session()->forget('product_tour_completed');
        session()->flash('force_start_product_tour', true);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'reset' => true,
            ]);
        }

        return redirect()->route('dashboard')->with('info', 'Tur panduan fitur dimulai ulang.');
    }

    /**
     * Retrieve the product tour step catalog tailored to one of the 8 user roles
     * in PiySchool Community Edition.
     *
     * @param  string|null  $rawRole  Raw role name from session or user model (defaults to 'Teacher' if empty).
     * @return array{
     *     role_label: string,
     *     subtitle: string,
     *     steps: array<int, array{target: string, icon: string, badge: string, title: string, description: string, flow_tip: string}>
     * }
     */
    public static function getRoleTourCatalog(?string $rawRole): array
    {
        // Normalize empty/null input to the default Teacher role.
        $role = trim((string) ($rawRole ?: 'Teacher'));

        // Map English/Indonesian role aliases into canonical catalog keys.
        $canonical = match ($role) {
            'Kepala Sekolah' => 'Kepala Sekolah',
            'Admin' => 'Admin Sekolah',
            'Akademik', 'Staf Akademik' => 'Staf Akademik',
            'Teacher', 'Guru' => 'Guru / Pendidik',
            'Pustakawan' => 'Pustakawan',
            'Petugas Arsip' => 'Petugas Arsip',
            'Student', 'Siswa' => 'Siswa',
            'Parent', 'Orang Tua', 'Wali' => 'Orang Tua / Wali',
            default => 'Guru / Pendidik',
        };

        // Define UI tour targets, icons, badges, titles, descriptions, and workflow tips per role.
        $catalogs = [
            'Kepala Sekolah' => [
                'role_label' => 'Kepala Sekolah / Pimpinan',
                'subtitle' => 'Panduan pengelolaan sekolah, setup akademik cepat, pengumuman internal, dan E-Rapor.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-school-flag',
                        'badge' => 'Langkah 1 • Dashboard Pimpinan',
                        'title' => 'Checklist Kesiapan & Setup Akademik 1-Klik',
                        'description' => 'Pantau jumlah siswa, guru, kehadiran staf hari ini, serta jalankan Setup Akademik 1-Klik untuk membuat Tahun Ajaran, Semester, dan Rombel sesuai jenjang (PAUD s.d. Kuliah).',
                        'flow_tip' => 'Alur Awal: Setup Akademik 1-Klik -> Atur Identitas & TTD di Pengaturan -> Kelola Guru & Siswa.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-bullhorn',
                        'badge' => 'Langkah 2 • Akademik, Perpustakaan & Arsip',
                        'title' => 'Pengawasan Operasional Sekolah Terpadu',
                        'description' => 'Akses seluruh modul inti sekolah: Pengumuman Internal, Data Guru & Staf, Struktur Akademik, Nilai & E-Rapor PDF, Perpustakaan, serta Arsip & Surat TU.',
                        'flow_tip' => 'Anda juga dapat mengunci semester saat finalisasi rapor dan mencetak Laporan Eksekutif PDF.',
                    ],
                    [
                        'target' => '[data-tour="topbar-profile"]',
                        'icon' => 'fa-gears',
                        'badge' => 'Langkah 3 • Identitas, Kop Surat & E-Signature',
                        'title' => 'Atur Logo, Kop Surat & Tanda Tangan Digital',
                        'description' => 'Buka menu Pengaturan Sekolah untuk mengunggah logo, mengisi kop surat resmi, dan menggambar tanda tangan digital (E-Signature) yang otomatis tampil di E-Rapor PDF.',
                        'flow_tip' => 'Klik ikon (?) di topbar kapan saja untuk mengulangi panduan ini.',
                    ],
                ],
            ],

            'Admin Sekolah' => [
                'role_label' => 'Administrator Sekolah',
                'subtitle' => 'Panduan pengelolaan data pokok akademik, akun pengguna, perpustakaan, dan arsip.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-building-user',
                        'badge' => 'Langkah 1 • Pusat Operasional Admin',
                        'title' => 'Ringkasan Data Pokok Sekolah',
                        'description' => 'Pantau total pengguna, siswa, guru, rombel, serta sebaran jumlah siswa per kelas langsung dari halaman dashboard.',
                        'flow_tip' => 'Alur Setup: Tahun Ajaran -> Jurusan & Kelas -> Guru & Siswa -> Jadwal.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-graduation-cap',
                        'badge' => 'Langkah 2 • Master Akademik & Kepegawaian',
                        'title' => 'Kelola Rombel, Guru, Siswa & Wali Murid',
                        'description' => 'Gunakan menu sidebar untuk mengelola karyawan, guru, siswa (termasuk import Excel/CSV), orang tua, serta operasional Perpustakaan dan Arsip TU.',
                        'flow_tip' => 'Gunakan fitur reset sandi 1-klik bila ada staf/guru yang lupa kata sandi.',
                    ],
                    [
                        'target' => '[data-tour="topbar-theme"]',
                        'icon' => 'fa-palette',
                        'badge' => 'Langkah 3 • Bahasa & Tema Warna',
                        'title' => 'Sesuaikan Bahasa, Aksen Warna & Mode Gelap',
                        'description' => 'Pilih bahasa tampilan, aksen warna, atau mode gelap dari bilah atas untuk kenyamanan kerja harian.',
                        'flow_tip' => 'Preferensi tema tersimpan otomatis di browser Anda.',
                    ],
                ],
            ],

            'Staf Akademik' => [
                'role_label' => 'Staf Kurikulum & Akademik',
                'subtitle' => 'Panduan penyusunan tahun ajaran, kelas, mata pelajaran, jadwal, dan pemantauan E-Rapor.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-book-open-reader',
                        'badge' => 'Langkah 1 • Dashboard Akademik',
                        'title' => 'Monitoring Tahun Ajaran & Jadwal Aktif',
                        'description' => 'Pantau status Tahun Ajaran, Semester aktif, rombel, mata pelajaran, serta jadwal mengajar terbaru.',
                        'flow_tip' => 'Pastikan setiap rombel sudah memiliki wali kelas dan jadwal pelajaran.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-calendar-days',
                        'badge' => 'Langkah 2 • Kurikulum, Presensi & E-Rapor',
                        'title' => 'Kelola Struktur Akademik & Cetak E-Rapor PDF',
                        'description' => 'Atur Tahun Ajaran, Semester, Jurusan, Tingkat Kelas (PAUD s.d. Kuliah), Rombel, Jadwal, Presensi, hingga cetak E-Rapor PDF siswa.',
                        'flow_tip' => 'Lakukan Check-In kehadiran staf harian langsung dari dashboard Anda.',
                    ],
                ],
            ],

            'Guru / Pendidik' => [
                'role_label' => 'Guru & Wali Kelas',
                'subtitle' => 'Panduan mengajar harian: Check-In staf, presensi token 6 karakter, materi kelas, dan E-Rapor.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-chalkboard-user',
                        'badge' => 'Langkah 1 • Check-In & Jadwal Hari Ini',
                        'title' => 'Presensi Kehadiran & Jadwal Mengajar',
                        'description' => 'Lakukan Check-In kehadiran harian langsung di dashboard dan pantau daftar jadwal kelas yang Anda ampu hari ini.',
                        'flow_tip' => 'Alur Harian: Check-In -> Buka Kelas -> Presensi Token -> Input Nilai.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-clipboard-check',
                        'badge' => 'Langkah 2 • Presensi Token 6 Karakter & E-Rapor',
                        'title' => 'Kelola Presensi Siswa, Materi & Nilai Rapor',
                        'description' => 'Buka sesi Presensi Token 6 karakter agar siswa dapat absen mandiri, bagikan materi/tugas pada Kelas Ajar, lalu input nilai dan cetak E-Rapor PDF.',
                        'flow_tip' => 'Predikat nilai akhir (A–E) dihitung otomatis saat Anda menyimpan nilai.',
                    ],
                ],
            ],

            'Pustakawan' => [
                'role_label' => 'Pustakawan Sekolah',
                'subtitle' => 'Panduan katalog koleksi buku, sirkulasi peminjaman, dan pengembalian buku.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-book-bookmark',
                        'badge' => 'Langkah 1 • Dashboard Perpustakaan',
                        'title' => 'Pantau Koleksi & Peminjaman Aktif',
                        'description' => 'Lihat total judul, eksemplar tersedia, peminjaman aktif, serta buku yang melewati jatuh tempo.',
                        'flow_tip' => 'Stok buku tersedia diperbarui otomatis saat transaksi pinjam dan kembali.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-book',
                        'badge' => 'Langkah 2 • Katalog & Sirkulasi',
                        'title' => 'Kelola Kategori, Buku & Transaksi Pinjam',
                        'description' => 'Tambahkan kategori dan buku baru lengkap dengan ISBN dan rak, lalu catat peminjaman dan pengembalian 1-klik.',
                        'flow_tip' => 'Jangan lupa Check-In kehadiran staf harian Anda di dashboard.',
                    ],
                ],
            ],

            'Petugas Arsip' => [
                'role_label' => 'Petugas Arsip & Persuratan TU',
                'subtitle' => 'Panduan arsip dokumen digital, surat masuk, dan surat keluar sekolah.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-folder-open',
                        'badge' => 'Langkah 1 • Dashboard Arsip & TU',
                        'title' => 'Ringkasan Dokumen & Agenda Persuratan',
                        'description' => 'Pantau jumlah arsip dokumen digital, surat masuk, dan surat keluar sekolah dalam satu tampilan.',
                        'flow_tip' => 'Buat kategori arsip terlebih dahulu agar penyimpanan berkas tertata rapi.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-envelope-open-text',
                        'badge' => 'Langkah 2 • Surat Masuk, Keluar & Repositori',
                        'title' => 'Catat Agenda Surat & Unggah Dokumen Resmi',
                        'description' => 'Kelola buku agenda surat masuk, nomor surat keluar, dan repositori SK/akreditasi digital sekolah.',
                        'flow_tip' => 'Lakukan Check-In kehadiran staf harian Anda di halaman dashboard.',
                    ],
                ],
            ],

            'Siswa' => [
                'role_label' => 'Portal Akademik Siswa',
                'subtitle' => 'Panduan jadwal kelas, presensi token 6 karakter, materi pelajaran, dan E-Rapor PDF.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-user-graduate',
                        'badge' => 'Langkah 1 • Dashboard Belajar Siswa',
                        'title' => 'Pantau Jadwal, Kehadiran & Pengumuman',
                        'description' => 'Lihat jadwal pelajaran kelasmu, persentase kehadiran, rata-rata nilai, tugas terbaru, serta pengumuman resmi sekolah.',
                        'flow_tip' => 'Gunakan menu Presensi Token untuk memasukkan kode 6 karakter dari gurumu.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-file-pdf',
                        'badge' => 'Langkah 2 • Kelas, Presensi & E-Rapor PDF',
                        'title' => 'Akses Materi Kelas & Unduh E-Rapor Resmi',
                        'description' => 'Buka menu Kelas & Materi untuk melihat bahan belajar, menu Presensi Token untuk absen kelas, dan menu E-Rapor Saya untuk mengunduh rapor PDF.',
                        'flow_tip' => 'Perbarui kata sandi akunmu melalui menu Profil di kanan atas.',
                    ],
                ],
            ],

            'Orang Tua / Wali' => [
                'role_label' => 'Portal Orang Tua / Wali Murid',
                'subtitle' => 'Panduan memantau jadwal belajar, pengumuman sekolah, dan E-Rapor PDF anak.',
                'steps' => [
                    [
                        'target' => '[data-tour="main-workspace"]',
                        'icon' => 'fa-people-roof',
                        'badge' => 'Langkah 1 • Dashboard Wali Murid',
                        'title' => 'Pantau Perkembangan Akademik Putra-Putri',
                        'description' => 'Lihat informasi kelas anak, jadwal pelajaran, pengumuman resmi sekolah, serta ringkasan nilai mata pelajaran terbaru.',
                        'flow_tip' => 'Buka menu E-Rapor Anak di sidebar untuk melihat dan mengunduh PDF rapor resmi.',
                    ],
                    [
                        'target' => '[data-tour="sidebar-menu"]',
                        'icon' => 'fa-file-lines',
                        'badge' => 'Langkah 2 • E-Rapor Resmi PDF',
                        'title' => 'Unduh E-Rapor Putra-Putri Kapan Saja',
                        'description' => 'Melalui menu E-Rapor Anak, Bapak/Ibu dapat memilih tahun ajaran & semester serta mencetak atau mengunduh E-Rapor PDF resmi ber-TTD kepala sekolah.',
                        'flow_tip' => 'Klik ikon (?) di kanan atas kapan saja untuk mengulangi panduan ini.',
                    ],
                ],
            ],
        ];

        // Return the matching catalog or safely fall back to the Teacher catalog.
        return $catalogs[$canonical] ?? $catalogs['Guru / Pendidik'];
    }
}
