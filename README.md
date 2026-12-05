# PiySchool Community Edition v1.0

![License: AGPL-3.0](https://img.shields.io/badge/License-AGPL--3.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20.svg)
![Mode](https://img.shields.io/badge/Mode-Single--School%20Self--Hosted-10B981.svg)

**PiySchool Community Edition** adalah Sistem Informasi Manajemen Sekolah (SIM Sekolah) berbasis **Laravel 12** yang bersifat **Open Source (GNU AGPL-3.0)**, dirancang khusus untuk **1 sekolah mandiri (Single-School, Self-Hosted)**. Cocok untuk sekolah jenjang PAUD, SD/MI, SMP/MTs, SMA/SMK/MA, kampus kecil, maupun sebagai proyek pembelajaran dan pengembangan bagi developer serta siswa **SMK RPL**.

> **English Summary:**
> **PiySchool Community Edition v1.0** is a free, open-source (**GNU AGPL-3.0**), single-school self-hosted School Management Information System built on Laravel 12. It provides core Academic operations (Academic Years, Semesters, PAUD-to-University Grade Levels, Classrooms, Subjects, Schedules, Teachers, Students, Parents, 6-Character Token Attendance, Grading & PDF E-Rapor), School Library, Digital Archive & Mail Administration (Arsip TU), Internal Announcements, 8-Role RBAC, Multi-language UI, and Dark Mode / Accent Theme customization—without paywalls or commercial lock-in. Need multi-branch Yayasan management, online SPP billing, CBT, AI E-Learning, or managed cloud hosting? Explore **PiySchool Cloud / Enterprise** at [https://piyschool.com](https://piyschool.com) or contact `admin@piyschool.com`.

---

## 1. Fitur Utama (Core Community Edition)

### Autentikasi, RBAC & Personalisasi
- Autentikasi lengkap: **Login**, **Logout**, **Lupa / Reset Password**, dan **Edit Profil**.
- **8 Role Standar Single-School:** `Kepala Sekolah`, `Admin`, `Akademik`, `Teacher`, `Student`, `Parent`, `Pustakawan`, `Petugas Arsip` (+ kustomisasi jabatan oleh Kepala Sekolah).
- **Dashboard per Role** lengkap dengan **Checklist Kesiapan Sekolah**, **Laporan Eksekutif Bulanan (Siap Cetak PDF)**, dan **Pengaturan Identitas, Logo, Kop Surat & Tanda Tangan Digital (E-Signature)** Kepala Sekolah.
- **Dukungan Multibahasa** (`lang/*.json`: Indonesia, English, Mandarin, Français, Español, Русский) serta **Dark Mode & Pilihan Warna Aksen**.

### Modul Akademik (`app/Modules/Academic`)
- **Struktur Akademik:** Tahun Ajaran, Semester (dengan fitur Kunci Semester), Jurusan/Program, Tingkat Kelas lengkap (**PAUD s.d. Perguruan Tinggi / Kuliah**), Rombel/Kelas, Kurikulum, dan Mata Pelajaran.
- **KBM & Kesiswaan:** Data Guru (termasuk Import Excel/CSV), Data Siswa tanpa batas kuota (termasuk Import Excel/CSV), Data Wali Murid, Jadwal Pelajaran, Kelas & Materi/Tugas Ajar, Kenaikan Kelas, Presensi Guru/Staf, dan Evaluasi Kinerja Guru.
- **Presensi Token 6 Karakter:** Guru membuka sesi token 6 karakter unik, siswa melakukan presensi mandiri melalui portal siswa.
- **Input Nilai & Cetak E-Rapor PDF:** Input nilai KI-3 & KI-4, auto-fill KKM, auto-generate deskripsi capaian kompetensi, serta cetak/unduh **E-Rapor PDF resmi** ber-kop surat dan tanda tangan digital (dapat diakses Staf/Guru, Siswa, dan Wali Murid).

### Modul Operasional Dasar
- **Perpustakaan (`app/Modules/Library`):** Kategori koleksi, katalog buku (ISBN, rak, stok), serta sirkulasi peminjaman & pengembalian.
- **Arsip & Persuratan TU (`app/Modules/Arsip`):** Repositori dokumen digital, kategori arsip, agenda Surat Masuk, dan agenda Surat Keluar.
- **Pengumuman Internal Sekolah (`/school/announcements`):** Siarkan informasi ke seluruh warga sekolah, khusus guru/staf, atau siswa/orang tua lengkap dengan teks siap bagikan ke grup WhatsApp.

---

## 2. Tutorial Pemasangan (Instalasi)

### Download Rilis Resmi (v1.0.0)
Pilih paket yang paling sesuai dengan kebutuhan Anda:
- **Installer Windows 1-Klik (`.exe`, 51,25 MB — Paling Mudah):** [PiySchool-Community-Setup-v1.0.0.exe](https://github.com/PiyXoX22/PiySchool-Community/releases/download/v1.0.0/PiySchool-Community-Setup-v1.0.0.exe)
  *Sudah termasuk wizard instalasi modern bergaya Odoo Community (icon & banner HiDPI), runtime PHP 8.2 portabel bawaan (tanpa perlu install XAMPP/Laragon/Composer), database SQLite + data demo siap pakai, Control Center GUI modern + System Tray + edit port & live server log (`PiySchool.exe`), dan uninstaller resmi Windows.*
- **Paket ZIP Siap Pakai (44,22 MB — Windows / Linux / macOS / cPanel):** [piyschool-community-v1.0.0.zip](https://github.com/PiyXoX22/PiySchool-Community/releases/download/v1.0.0/piyschool-community-v1.0.0.zip)
- **Verifikasi Checksum SHA-256:** [SHA256SUMS.txt](https://github.com/PiyXoX22/PiySchool-Community/releases/download/v1.0.0/SHA256SUMS.txt)

---

### Opsi 1: Installer Windows 1-Klik (`.exe` Bergaya Odoo Community — Rekomendasi)

Cocok untuk pengguna Windows 10/11 (64-bit) yang ingin langsung memakai PiySchool Community **tanpa instalasi PHP, Laragon, XAMPP, atau Composer**.

1. Unduh **`PiySchool-Community-Setup-v1.0.0.exe`** dari link di atas.
2. Klik dua kali file `.exe` untuk membuka **Wizard Instalasi PiySchool Community**:
   - **License Agreement:** Setujui lisensi GNU AGPL-3.0.
   - **Destination Folder:** Pilih folder instalasi (default: `%LOCALAPPDATA%\PiySchool Community`, tidak butuh hak Administrator).
   - **Konfigurasi Server Lokal:** Tentukan port server lokal (default: `8000`).
   - **Additional Tasks:** Pilih pembuatan pintasan **Desktop** dan opsi **jalankan otomatis saat Windows menyala** (opsional).
3. Klik **Install** — installer akan mengekstrak runtime PHP 8.2 + aplikasi + database demo, lalu secara otomatis menjalankan `key:generate`, `storage:link`, dan pembersihan cache.
4. Klik **Finish** dengan centang **Jalankan PiySchool Community sekarang** aktif.
5. **Panel Kontrol `PiySchool.exe`** akan menyalakan server lokal secara senyap di latar belakang (tanpa jendela CMD hitam), tampil di **System Tray**, dan otomatis membuka browser ke **`http://127.0.0.1:8000/login`**.
6. Untuk menghapus aplikasi kapan saja, gunakan **Settings → Apps → Installed apps → PiySchool Community → Uninstall** (server akan dihentikan otomatis sebelum file dihapus).

> **Catatan Windows SmartScreen:** Karena installer open-source ini belum ditandatangani sertifikat berbayar (EV Code Signing), Windows mungkin menampilkan peringatan *"Windows protected your PC"*. Klik **More info** → **Run anyway**.

> **Build Installer Sendiri (Developer):** Seluruh skrip pembangun installer tersedia di folder [`installer/`](installer/) (`PiySchoolLauncher.cs`, `piyschool-community.iss`, `build-installer.ps1`).

---

### Prasyarat Sistem (Untuk Opsi ZIP & Source Code)
- **PHP 8.2+** dengan ekstensi aktif: `pdo_sqlite` (atau `pdo_mysql`), `mbstring`, `openssl`, `intl`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`
- **SQLite 3** (bawaan, langsung jalan) atau **MySQL 8.0+ / MariaDB 10.6+**
- **Composer 2.x** *(hanya diperlukan jika instalasi dari `git clone` / source code)*

---

### Opsi 2: Pemasangan Cepat Menggunakan ZIP Siap Pakai (Tanpa Composer)

#### 1. Lokal Windows (Laragon / XAMPP / PHP CLI)
1. Unduh dan ekstrak **`piyschool-community-v1.0.0.zip`** ke folder kerja Anda (contoh: `C:\laragon\www\piyschool-community` atau `C:\xampp\htdocs\piyschool-community`).
2. Buka Terminal / PowerShell di dalam folder hasil ekstrak, lalu jalankan:
   ```bash
   php artisan storage:link
   php artisan serve
   ```
3. Buka browser di **`http://127.0.0.1:8000`**.
   Aplikasi akan **otomatis redirect ke `/login`** dan langsung siap digunakan dengan akun demo di bawah.

> **Tips Laragon:** Klik kanan ikon Laragon → **Reload** lalu akses `http://piyschool-community.test` (pastikan Document Root mengarah ke folder `public/`).

#### 2. Shared Hosting / cPanel (Tanpa SSH & Tanpa Composer)
1. Masuk ke **cPanel → File Manager** dan unggah `piyschool-community-v1.0.0.zip` ke direktori root akun hosting (sejajar dengan `public_html`, misal `/home/username/piyschool`).
2. Ekstrak file ZIP melalui File Manager.
3. Pada menu **Domains** di cPanel, arahkan **Document Root** domain/subdomain sekolah Anda ke folder `public` di dalam hasil ekstrak:
   ```text
   /home/username/piyschool/piyschool-community-v1.0.0/public
   ```
4. Buka **Select PHP Version / MultiPHP Manager**, pilih **PHP 8.2 / 8.3**, dan pastikan ekstensi `pdo_sqlite` (atau `pdo_mysql`), `intl`, `fileinfo`, dan `gd` aktif.
5. Edit file `.env` sesuai domain sekolah:
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://portal.sekolahanda.sch.id
   ```
6. Pastikan permission folder `storage/`, `bootstrap/cache/` (`755`) dan file `database/database.sqlite` (`664`) dapat ditulis.
7. Buka domain Anda di browser — portal login langsung tampil.

#### 3. VPS Linux (Ubuntu / Debian + Nginx)
```bash
# 1. Unduh dan ekstrak paket siap pakai
cd /var/www
sudo wget https://github.com/PiyXoX22/PiySchool-Community/releases/download/v1.0.0/piyschool-community-v1.0.0.zip
sudo unzip piyschool-community-v1.0.0.zip
sudo mv piyschool-community-v1.0.0 piyschool

# 2. Atur hak akses direktori
cd /var/www/piyschool
sudo chown -R www-data:www-data storage bootstrap/cache database
sudo chmod -R 775 storage bootstrap/cache database

# 3. Buat APP_KEY unik baru, tautkan storage, dan optimasi cache
sudo -u www-data php artisan key:generate --force
sudo -u www-data php artisan storage:link
sudo -u www-data php artisan optimize
```
Arahkan `root` virtual host Nginx/Apache ke `/var/www/piyschool/public` (contoh tersedia di `nginx.conf.example`).

---

### Opsi 3: Pemasangan dari Source Code (`git clone` + Composer)

```bash
# 1. Clone repositori
git clone https://github.com/PiyXoX22/PiySchool-Community.git
cd PiySchool-Community

# 2. Install dependensi PHP
composer install

# 3. Salin file konfigurasi environment & buat APP_KEY
cp .env.example .env
php artisan key:generate

# 4. Buat file database SQLite kosong
# Linux / macOS:
touch database/database.sqlite
# Windows PowerShell:
# New-Item -ItemType File -Path database/database.sqlite -Force

# 5. Jalankan migrasi & seeder demo SMA Nusantara Community
php artisan migrate --seed

# 6. Tautkan storage publik (untuk logo, TTD digital, dan berkas arsip)
php artisan storage:link

# 7. Jalankan server pengembangan
php artisan serve
```

Buka browser di **`http://127.0.0.1:8000`** (otomatis mengarah ke **`/login`**).

---

### Menggunakan MySQL / MariaDB (Opsional)
Jika ingin menggunakan **MySQL / MariaDB** alih-alih SQLite, buat database kosong terlebih dahulu lalu edit file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=piyschool_community
DB_USERNAME=root
DB_PASSWORD=password_mysql_anda
```

Lalu jalankan migrasi & seeder:

```bash
php artisan migrate:fresh --seed
```

### Checklist Keamanan Produksi
Sebelum dipakai secara resmi oleh sekolah:
1. Jalankan `php artisan key:generate --force` untuk menghasilkan `APP_KEY` unik di server Anda.
2. Pastikan `APP_ENV=production` dan `APP_DEBUG=false` pada `.env`.
3. Ganti seluruh kata sandi akun demo atau nonaktifkan akun demo yang tidak diperlukan.

---

## 3. Daftar Akun Demo (`CommunityDemoSeeder`)

Setelah menjalankan `php artisan migrate --seed`, sistem otomatis membuat 1 sekolah demo (**SMA Nusantara Community**) lengkap dengan Tahun Ajaran `2026/2027`, Semester Ganjil/Genap, Tingkat PAUD–Kuliah, 3 Kelas (`X MIPA 1`, `XI MIPA 1`, `XII MIPA 1`), 4 Mata Pelajaran, data nilai/E-Rapor, contoh buku perpustakaan, arsip surat, pengumuman, serta 8 akun demo berikut:

| Role | Email Login | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Kepala Sekolah** | `kepsek@nusantara.sch.id` | `password` | Penuh: Akademik, Pengumuman, Laporan Eksekutif PDF, Pengaturan Kop & TTD, Manajemen Jabatan |
| **Admin** | `admin@nusantara.sch.id` | `password` | Administrasi sekolah, data pengguna/staf, akademik, perpustakaan, arsip, pengaturan institusi |
| **Akademik** | `akademik@nusantara.sch.id` | `password` | Tahun Ajaran, Semester, Jurusan, Kelas, Mapel, Kurikulum, Jadwal, Kenaikan Kelas, Nilai & E-Rapor |
| **Teacher** | `guru@nusantara.sch.id` | `password` | Jadwal mengajar, materi & tugas, Presensi Token 6 Karakter, Input Nilai & E-Rapor PDF |
| **Student** | `siswa@nusantara.sch.id` | `password` | Presensi Token 6 Karakter, materi & tugas kelas, unduh E-Rapor PDF sendiri |
| **Parent** | `wali@nusantara.sch.id` | `password` | Pantau profil, kehadiran, ringkasan nilai, dan unduh E-Rapor PDF anak |
| **Pustakawan** | `pustakawan@nusantara.sch.id` | `password` | Katalog buku, kategori koleksi, dan sirkulasi peminjaman perpustakaan |
| **Petugas Arsip** | `arsip@nusantara.sch.id` | `password` | Repositori dokumen arsip digital, agenda Surat Masuk & Surat Keluar TU |

> **Peringatan Keamanan:** Segera ganti seluruh kata sandi akun demo atau hapus akun yang tidak diperlukan sebelum menggunakan aplikasi di server produksi.

---

## 4. Perbandingan PiySchool Community vs PiySchool Cloud / Enterprise

| Aspek / Fitur | PiySchool Community (Gratis / AGPL-3.0) | PiySchool Cloud / Enterprise |
| :--- | :---: | :---: |
| **Lisensi & Biaya** | **Gratis & Open Source (AGPL-3.0)** | Langganan Cloud SaaS / Lisensi Komersial |
| **Model Deployment** | Self-Hosted (**1 Sekolah / Single-School**) | Managed Cloud / Multi-Tenant & **Yayasan Multi-Cabang** |
| **Batas Kuota Siswa** | Tidak dibatasi (bergantung kapasitas server Anda) | Skala terkelola + SLA & infrastruktur teroptimasi |
| **Akademik Inti, Presensi Token 6 Karakter & E-Rapor PDF** | Tersedia Penuh | Tersedia Penuh |
| **Perpustakaan, Arsip TU & Pengumuman Sekolah** | Tersedia Penuh | Tersedia Penuh |
| **Multibahasa (6 Bahasa) & Dark Mode / Accent Color** | Tersedia Penuh | Tersedia Penuh |
| **Keuangan SPP Online (Midtrans), Akuntansi, RAB & Payroll** | — | Tersedia |
| **PPDB Online, CBT Ujian Online & E-Learning AI Grader** | — | Tersedia |
| **BK, SIMASET (QR Aset), POS Kantin, Pengadaan & Ekstrakurikuler** | — | Tersedia |
| **Asrama/Tahfidz, Transportasi, UKS, Donasi & Absensi Gerbang** | — | Tersedia |
| **7 Tema Website Resmi Sekolah + Subdomain & WhatsApp Gateway Massal** | — | Tersedia |
| **REST API, Aplikasi Mobile, SSO & Backup Otomatis Terkelola** | — | Tersedia |
| **Dukungan Teknis Resmi & Lisensi Komersial (Non-AGPL)** | Komunitas (GitHub Issues/PR) | Dukungan Prioritas & SLA Resmi |

Tertarik dengan layanan **PiySchool Cloud (siap pakai tanpa kelola server)**, fitur lengkap **Enterprise/Yayasan Multi-Cabang**, atau membutuhkan **Lisensi Komersial** untuk distribusi tertutup?
- Website Resmi: **[https://piyschool.com](https://piyschool.com)**
- Email Bisnis & Lisensi: **[admin@piyschool.com](mailto:admin@piyschool.com)**

---

## Lisensi

Proyek ini dilisensikan di bawah **GNU Affero General Public License v3.0 (AGPL-3.0)** — lihat berkas [LICENSE](LICENSE) untuk ketentuan lengkap. Jika Anda memodifikasi dan menjalankan aplikasi ini sebagai layanan jaringan, Anda wajib membuka kode sumber modifikasi Anda sesuai ketentuan AGPL-3.0, atau menghubungi `admin@piyschool.com` untuk opsi lisensi komersial.
