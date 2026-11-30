<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Illuminate\Support\Str;

/**
 * Helper service for forgiving Excel/CSV school data imports and template generation.
 *
 * Provides header synonym matching (to tolerate varied column titles from school admin staff),
 * normalization helpers for Indonesian phone numbers, genders, and dates, plus styled
 * PhpSpreadsheet templates for student and teacher bulk imports.
 */
class SmartSchoolImportService
{
    /**
     * Dictionary of column header synonyms used to tolerate varied naming and typos
     * in spreadsheets uploaded by school administration staff (TU).
     *
     * @var array<string, array<int, string>>
     */
    protected static array $synonyms = [
        'name' => [
            'nama',
            'nama_lengkap',
            'nama_siswa',
            'nama_murid',
            'nama_peserta_didik',
            'nama_guru',
            'nama_pendidik',
            'nama_pengajar',
            'name',
            'full_name',
            'student_name',
            'teacher_name',
            'namasiswa',
            'namaguru',
            'namalengkap'
        ],
        'nis' => [
            'nis',
            'no_induk',
            'nomor_induk',
            'no_induk_siswa',
            'nis_siswa',
            'nomor_induk_siswa',
            'noinduk',
            'nomorinduk'
        ],
        'nisn' => [
            'nisn',
            'nomor_induk_siswa_nasional',
            'no_nisn',
            'nomor_nisn',
            'nonisn'
        ],
        'nip' => [
            'nip',
            'no_nip',
            'nomor_induk_pegawai',
            'nip_guru',
            'nuptk',
            'no_nuptk',
            'id_pegawai',
            'nonip',
            'nomornip'
        ],
        'gender' => [
            'gender',
            'jenis_kelamin',
            'jk',
            'sex',
            'l_p',
            'lp',
            'kelamin',
            'jeniskelamin',
            'j_k'
        ],
        'birth_place' => [
            'tempat_lahir',
            'tmpt_lahir',
            'kota_lahir',
            'birth_place',
            'tempat_lhr',
            'tempatlahir',
            'tmptlahir'
        ],
        'birth_date' => [
            'tanggal_lahir',
            'tgl_lahir',
            'tgl_lhr',
            'tgl',
            'birth_date',
            'birthdate',
            'dob',
            'tanggal_lhr',
            'tanggallahir',
            'tgllahir'
        ],
        'email' => [
            'email',
            'e_mail',
            'surel',
            'alamat_email',
            'email_address',
            'alamatemail'
        ],
        'phone' => [
            'phone',
            'no_hp',
            'nomor_hp',
            'no_telepon',
            'nomor_telepon',
            'no_wa',
            'nomor_wa',
            'telepon',
            'whatsapp',
            'telp',
            'nohp',
            'kontak',
            'no_telp',
            'handphone',
            'hp',
            'nowa',
            'nomorwa',
            'nomorhp'
        ],
        'nik' => [
            'nik',
            'no_ktp',
            'nomor_ktp',
            'nomor_induk_kependudukan',
            'nik_ktp',
            'noktp',
            'nomorktp'
        ],
        'kk' => [
            'no_kk',
            'nomor_kk',
            'kartu_keluarga',
            'kk',
            'nokk',
            'nomorkk'
        ],
        'classroom' => [
            'kelas',
            'classroom',
            'rombel',
            'nama_kelas',
            'ruang_kelas',
            'tingkat_kelas',
            'kelas_saat_ini',
            'namakelas',
            'rombel_saat_ini'
        ],
        'subject' => [
            'mapel',
            'mata_pelajaran',
            'subject',
            'pengampu',
            'guru_mapel',
            'bidang_studi',
            'matapelajaran',
            'gurumapel'
        ],
        'address' => [
            'alamat',
            'alamat_rumah',
            'tempat_tinggal',
            'domisili',
            'address',
            'alamat_lengkap'
        ],
    ];

    /**
     * Mapping of Indonesian and English month names/abbreviations to 2-digit month numbers
     * for flexible birth-date parsing.
     *
     * @var array<string, string>
     */
    protected static array $indoMonths = [
        'januari' => '01',
        'jan' => '01',
        'februari' => '02',
        'feb' => '02',
        'maret' => '03',
        'mar' => '03',
        'april' => '04',
        'apr' => '04',
        'mei' => '05',
        'may' => '05',
        'juni' => '06',
        'jun' => '06',
        'juli' => '07',
        'jul' => '07',
        'agustus' => '08',
        'agt' => '08',
        'aug' => '08',
        'september' => '09',
        'sep' => '09',
        'oktober' => '10',
        'okt' => '10',
        'oct' => '10',
        'november' => '11',
        'nov' => '11',
        'desember' => '12',
        'des' => '12',
        'dec' => '12'
    ];

    /**
     * Map a raw spreadsheet column header to its normalized canonical field key.
     *
     * @param string $rawHeader The original header text from the uploaded Excel/CSV file.
     * @return string Canonical field name (e.g., 'name', 'nis', 'phone') or a cleaned snake_case key.
     */
    public static function mapHeaderToCanonical(string $rawHeader): string
    {
        // Normalize raw header: lowercase, trim whitespace, and replace non-alphanumeric chars with underscores.
        $clean = strtolower(trim($rawHeader));
        $clean = preg_replace('/[^a-z0-9]/', '_', $clean);
        $clean = trim(preg_replace('/_+/', '_', $clean), '_');

        // Step 1: Check for an exact match against canonical keys or known synonym variations.
        foreach (self::$synonyms as $canonicalKey => $variations) {
            if ($clean === $canonicalKey || in_array($clean, $variations)) {
                return $canonicalKey;
            }
            // Step 2: Fuzzy substring match for variations of at least 4 characters (e.g., 'no_hp_wali' -> 'phone').
            foreach ($variations as $var) {
                if (strlen($var) >= 4 && str_contains($clean, $var)) {
                    return $canonicalKey;
                }
            }
        }

        // Fall back to the cleaned header name if no synonym matched.
        return $clean;
    }

    /**
     * Normalize a phone number into standard Indonesian local format (`08...`).
     *
     * @param string|null $phone Raw phone string from the spreadsheet.
     * @return string|null Normalized digits starting with '0', or null if empty/invalid.
     */
    public static function normalizePhone(?string $phone): ?string
    {
        if (empty($phone))
            return null;

        // Strip all non-numeric characters such as spaces, '+', hyphens, or parentheses.
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (empty($digits))
            return null;

        // Convert international Indonesian prefix '62...' to local '0...'.
        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        // Prepend '0' if Excel stripped the leading zero from a valid 9+ digit number (e.g., 8123456789).
        if (!str_starts_with($digits, '0') && strlen($digits) >= 9) {
            return '0' . $digits;
        }
        return $digits;
    }

    /**
     * Normalize gender text into `'male'` or `'female'`.
     *
     * Tolerates common Indonesian and English variations such as `L`, `P`, `Laki-laki`,
     * `Perempuan`, `Pria`, `Wanita`, `Male`, `Female`, `1`, and `2`.
     *
     * @param string|null $gender Raw gender value from the spreadsheet.
     * @return string Normalized value: `'female'` or `'male'`.
     */
    public static function normalizeGender(?string $gender): string
    {
        $raw = strtolower(trim((string) $gender));

        // Match common female representations; default everything else to 'male'.
        if (in_array($raw, ['p', 'perempuan', 'wanita', 'female', 'f', '2', 'putri'])) {
            return 'female';
        }
        return 'male';
    }

    /**
     * Normalize a birth date from common spreadsheet formats into `Y-m-d`.
     *
     * Supports Excel numeric serial dates, Indonesian month text (e.g., `"15 Agustus 2008"`),
     * `DD/MM/YYYY` / `DD-MM-YYYY`, and standard PHP `strtotime` formats.
     *
     * @param mixed $value Raw cell value (numeric serial date or date string).
     * @return string|null Formatted `YYYY-MM-DD` date string, or null if empty/unparseable.
     */
    public static function normalizeDate($value): ?string
    {
        if (empty($value))
            return null;

        // 1. Handle numeric Excel serial dates (e.g., 42350).
        if (is_numeric($value) && (float) $value > 1000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
            }
        }

        $str = trim((string) $value);

        // 2. Detect text containing Indonesian month names, e.g., "15 Agustus 2008" or "15-Agt-2008".
        foreach (self::$indoMonths as $mName => $mNum) {
            if (stripos($str, $mName) !== false) {
                $converted = preg_replace('/' . preg_quote($mName, '/') . '/i', '-' . $mNum . '-', $str);
                $cleanDate = preg_replace('/[^\d\-]/', '', $converted);
                $parts = explode('-', $cleanDate);
                if (count($parts) === 3) {
                    $day = str_pad($parts[0], 2, '0', STR_PAD_LEFT);
                    $month = str_pad($parts[1], 2, '0', STR_PAD_LEFT);
                    $year = $parts[2];
                    if (strlen($year) === 4) {
                        return "{$year}-{$month}-{$day}";
                    }
                }
            }
        }

        // 3. Parse explicit DD/MM/YYYY, DD-MM-YYYY, or DD.MM.YYYY formats.
        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $str, $matches)) {
            $day = str_pad($matches[1], 2, '0', STR_PAD_LEFT);
            $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
            $year = $matches[3];
            return "{$year}-{$month}-{$day}";
        }

        // 4. Fallback to PHP's strtotime parser after normalizing slashes to hyphens.
        $ts = strtotime(str_replace('/', '-', $str));
        if ($ts && $ts > 0) {
            return date('Y-m-d', $ts);
        }

        return null;
    }

    /**
     * Generate a styled Excel import template for Student records with realistic examples.
     *
     * @return Spreadsheet Ready-to-export PhpSpreadsheet workbook for student import.
     */
    public static function createStudentSpreadsheet(): Spreadsheet
    {
        // Initialize a new Excel workbook and name the active worksheet.
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Siswa');

        // Define column headers (* marks required columns for admin staff).
        $headers = [
            'A1' => 'Nama Lengkap *',
            'B1' => 'NIS',
            'C1' => 'NISN',
            'D1' => 'Kelas / Rombel *',
            'E1' => 'Jenis Kelamin (L/P)',
            'F1' => 'Tempat Lahir',
            'G1' => 'Tanggal Lahir (DD/MM/YYYY)',
            'H1' => 'No WhatsApp / HP',
            'I1' => 'Email Siswa (Opsional)',
            'J1' => 'NIK Siswa',
            'K1' => 'Alamat Rumah',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Apply Enterprise Navy Blue styling to the header row for clear visual hierarchy.
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E40AF'], // Enterprise Navy Blue
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Provide realistic sample rows so staff understand the expected format for each column.
        $examples = [
            ['Muhammad Farhan Al-Fatih', '20261001', '0081234567', 'X IPA 1', 'L', 'Jakarta', '14/05/2008', '081234567890', '', '3201234567890001', 'Jl. Merdeka No. 10'],
            ['Siti Nurhaliza Putri', '20261002', '0081234568', 'X IPA 1', 'P', 'Bandung', '20/08/2008', '081234567891', '', '3201234567890002', 'Jl. Melati No. 4'],
            ['Budi Santoso', '20261003', '0081234569', 'X IPA 2', 'L', 'Surabaya', '03/11/2008', '081234567892', '', '3201234567890003', 'Jl. Mawar No. 12'],
        ];

        // Write sample values explicitly as strings so Excel preserves leading zeros (NISN, phone, NIK).
        $rowNum = 2;
        foreach ($examples as $row) {
            $col = 'A';
            foreach ($row as $val) {
                $sheet->setCellValueExplicit($col . $rowNum, (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $col++;
            }
            $rowNum++;
        }

        // Auto-size all columns to prevent truncated header or sample text.
        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Generate a styled Excel import template for Teacher & Education Staff records.
     *
     * @return Spreadsheet Ready-to-export PhpSpreadsheet workbook for teacher import.
     */
    public static function createTeacherSpreadsheet(): Spreadsheet
    {
        // Initialize a new Excel workbook and name the active worksheet.
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Guru & Pendidik');

        // Define column headers (* marks required columns for admin staff).
        $headers = [
            'A1' => 'Nama Lengkap Guru *',
            'B1' => 'NIP / NUPTK',
            'C1' => 'Mata Pelajaran (Mapel) *',
            'D1' => 'Jenis Kelamin (L/P)',
            'E1' => 'No WhatsApp / HP *',
            'F1' => 'Email Guru (Opsional)',
            'G1' => 'Tempat Lahir',
            'H1' => 'Tanggal Lahir (DD/MM/YYYY)',
            'I1' => 'Alamat Domisili',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Apply Enterprise Teal Green styling to distinguish the teacher template from the student template.
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F766E'], // Enterprise Teal Green
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Provide realistic sample teacher rows as formatting guidance.
        $examples = [
            ['Drs. Bambang Hidayat, M.Pd.', '197508122000031001', 'Matematika', 'L', '081298765431', 'bambang.hidayat@school.id', 'Semarang', '12/08/1975', 'Jl. Guru Bangsa No. 1'],
            ['Dewi Sartika, S.Pd.', '198203152005012002', 'Bahasa Indonesia', 'P', '081298765432', 'dewi.sartika@school.id', 'Yogyakarta', '15/03/1982', 'Jl. Cendrawasih No. 5'],
            ['Rian Kusuma, S.Kom.', '199011242018021003', 'Informatika', 'L', '081298765433', 'rian.kusuma@school.id', 'Jakarta', '24/11/1990', 'Jl. Sudirman Kav. 8'],
        ];

        // Write sample values explicitly as strings so NIP and phone leading zeros are preserved.
        $rowNum = 2;
        foreach ($examples as $row) {
            $col = 'A';
            foreach ($row as $val) {
                $sheet->setCellValueExplicit($col . $rowNum, (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $col++;
            }
            $rowNum++;
        }

        // Auto-size all columns to fit headers and sample data cleanly.
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}

