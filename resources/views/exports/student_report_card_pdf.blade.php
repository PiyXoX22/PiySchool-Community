{{--
    Template: Student E-Report Card PDF (E-Rapor)
    Purpose: Generates a printable A4 portrait PDF report card containing school letterhead, student identity,
             subject grades & predicates, attendance summary, homeroom teacher notes, and three-party signatures.
    Key Variables:
      - `$student`: Student model (with `user`, `nis`, `nisn`, `classroom`, `grades`, `school`).
      - `$grades`: Collection of subject grade records (falls back to `$student->grades`).
      - `$school`: School model (falls back to `$student->school` or first `School` record).
      - `$attendancesSummary`: Associative array with keys `sakit`, `izin`, `alpha`, `hadir`.
      - `$semester`, `$academicYear`: Optional semester and academic year objects.
    User Actions: Rendered server-side to PDF for download or printing.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Rapor - {{ $student->user->name ?? 'Siswa' }} ({{ $student->nis ?? '-' }})</title>
    @php
        // Resolve fallback collections and school metadata if not explicitly passed by the controller
        $grades = $grades ?? ($student->grades ?? collect());
        $school = $school ?? ($student->school ?? \App\Core\Models\School::first());
        $attendancesSummary = $attendancesSummary ?? [
            'sakit' => 0,
            'izin' => 0,
            'alpha' => 0,
            'hadir' => 0,
        ];
    @endphp
    <style>
        /* A4 Portrait page setup for PDF rendering */
        @page {
            margin: 1.2cm 1.5cm 1.2cm 1.5cm;
            size: A4 portrait;
        }

        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        /* Official School Letterhead */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .kop-logo {
            width: 80px;
            vertical-align: middle;
            text-align: center;
        }

        .kop-logo img {
            max-width: 75px;
            max-height: 75px;
        }

        .kop-text {
            text-align: center;
            vertical-align: middle;
        }

        .kop-subhead {
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #475569;
        }

        .kop-school {
            font-size: 15pt;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #0f172a;
            margin: 2px 0;
        }

        .kop-info {
            font-size: 8pt;
            color: #64748b;
            line-height: 1.3;
        }

        .kop-divider {
            border-top: 2px solid #0f172a;
            border-bottom: 0.8px solid #0f172a;
            height: 2px;
            margin: 6px 0 14px 0;
        }

        /* Report Document Title */
        .report-title {
            text-align: center;
            margin-bottom: 14px;
        }

        .report-title h2 {
            font-size: 12pt;
            font-weight: 800;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.5px;
            color: #0f172a;
        }

        .report-title p {
            font-size: 8.5pt;
            color: #475569;
            margin: 2px 0 0 0;
        }

        /* Student Identity Table */
        .identity-table {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .identity-table td {
            padding: 2.5px 4px;
            vertical-align: top;
        }

        .identity-label {
            width: 18%;
            color: #475569;
            font-weight: 600;
        }

        .identity-colon {
            width: 2%;
            text-align: center;
        }

        .identity-val {
            width: 30%;
            font-weight: bold;
            color: #0f172a;
        }

        /* Grades & Attendance Data Tables */
        .table-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.5pt;
        }

        .table-data th,
        .table-data td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: middle;
        }

        .table-data th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-align: center;
            font-size: 8pt;
            text-transform: uppercase;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-bold { font-weight: bold; }

        .badge-pred {
            display: inline-block;
            font-weight: 800;
            font-size: 8.5pt;
            padding: 1px 6px;
            border-radius: 4px;
        }
        .pred-A { color: #047857; }
        .pred-B { color: #1d4ed8; }
        .pred-C { color: #b45309; }
        .pred-D, .pred-E { color: #b91c1c; }

        /* Attendance & Teacher Notes Layout */
        .grid-2 {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .grid-2 td {
            vertical-align: top;
            padding: 0 4px;
        }

        .section-heading {
            font-size: 8.5pt;
            font-weight: 800;
            text-transform: uppercase;
            color: #0f172a;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }

        .notes-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 6px 8px;
            font-size: 8pt;
            background-color: #f8fafc;
            min-height: 48px;
            line-height: 1.35;
        }

        /* Signature Section */
        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 8.5pt;
            page-break-inside: avoid;
        }

        .signature-table td {
            text-align: center;
            vertical-align: top;
            width: 33.33%;
            padding: 4px;
        }

        .sig-space {
            height: 65px;
            position: relative;
        }

        .sig-space img {
            max-height: 60px;
            max-width: 140px;
            display: block;
            margin: 0 auto;
        }

        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            color: #0f172a;
        }

        .sig-nip {
            font-size: 7.5pt;
            color: #64748b;
        }
    </style>
</head>
<body>

    {{-- School Official Letterhead (Logo & Contact Details) --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                {{-- Check storage and public paths sequentially for the school logo, falling back to a text placeholder --}}
                @if(!empty($school->logo) && file_exists(storage_path('app/public/' . $school->logo)))
                    <img src="{{ storage_path('app/public/' . $school->logo) }}" alt="Logo">
                @elseif(!empty($school->logo_path) && file_exists(storage_path('app/public/' . $school->logo_path)))
                    <img src="{{ storage_path('app/public/' . $school->logo_path) }}" alt="Logo">
                @elseif(!empty($school->logo) && file_exists(public_path($school->logo)))
                    <img src="{{ public_path($school->logo) }}" alt="Logo">
                @elseif(file_exists(public_path('assets/logo.png')))
                    <img src="{{ public_path('assets/logo.png') }}" alt="Logo PiySchool">
                @else
                    <div style="width: 60px; height: 60px; border: 2px solid #cbd5e1; border-radius: 50%; line-height: 56px; font-weight: 900; font-size: 11pt; color: #475569; margin: 0 auto;">
                        LOGO
                    </div>
                @endif
            </td>
            <td class="kop-text">
                <div class="kop-subhead">{{ $school->government_header ?? 'PEMERINTAH DAERAH PROVINSI / YAYASAN PENDIDIKAN' }}</div>
                <div class="kop-school">{{ $school->name ?? 'INSTITUSI SEKOLAH' }}</div>
                <div class="kop-info">
                    {{ $school->address ?? 'Alamat Institusi Pendidikan Terakreditasi' }}
                    @if(!empty($school->postal_code)) Kode Pos: {{ $school->postal_code }} @endif
                    <br>
                    @if(!empty($school->phone)) Telp: {{ $school->phone }} &bull; @endif
                    @if(!empty($school->email)) Email: {{ $school->email }} &bull; @endif
                    NPSN: {{ $school->npsn ?? '-' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="kop-divider"></div>

    {{-- Report Card Title --}}
    <div class="report-title">
        <h2>LAPORAN CAPAIAN HASIL BELAJAR PESERTA DIDIK</h2>
        <p>E-Rapor Digital Resmi Institusi Pendidikan</p>
    </div>

    {{-- Student & Academic Period Identity Grid --}}
    <table class="identity-table">
        <tr>
            <td class="identity-label">Nama Siswa</td>
            <td class="identity-colon">:</td>
            <td class="identity-val">{{ $student->user->name ?? '-' }}</td>
            <td class="identity-label">Kelas / Fase</td>
            <td class="identity-colon">:</td>
            <td class="identity-val">{{ $student->classroom->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="identity-label">NIS / NISN</td>
            <td class="identity-colon">:</td>
            <td class="identity-val">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
            <td class="identity-label">Semester</td>
            <td class="identity-colon">:</td>
            <td class="identity-val">{{ $semester->name ?? 'Semester 1' }}</td>
        </tr>
        <tr>
            <td class="identity-label">Satuan Pendidikan</td>
            <td class="identity-colon">:</td>
            <td class="identity-val">{{ $school->name ?? 'Sekolah' }}</td>
            <td class="identity-label">Tahun Pelajaran</td>
            <td class="identity-colon">:</td>
            <td class="identity-val">{{ $academicYear->year ?? ($academicYear->name ?? date('Y') . '/' . (date('Y') + 1)) }}</td>
        </tr>
    </table>

    {{-- Subject Grades & Competency Achievement Table --}}
    <table class="table-data">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 32%;">Mata Pelajaran</th>
                <th style="width: 11%;">Nilai Pengetahuan</th>
                <th style="width: 11%;">Nilai Keterampilan</th>
                <th style="width: 11%;">Nilai Akhir</th>
                <th style="width: 8%;">Predikat</th>
                <th style="width: 22%;">Capaian Kompetensi / Catatan</th>
            </tr>
        </thead>
        <tbody>
            @php
                // Track running sum and count of subjects to calculate the overall average
                $totalScore = 0;
                $countSubjects = 0;
            @endphp
            @forelse($grades as $index => $grade)
                @php
                    // Accumulate final score and derive grade predicate letter (A-E) if not already set
                    $final = (float) $grade->final_score;
                    $totalScore += $final;
                    $countSubjects++;
                    $pred = $grade->predicate ?? ($final >= 90 ? 'A' : ($final >= 80 ? 'B' : ($final >= 70 ? 'C' : ($final >= 60 ? 'D' : 'E'))));
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="font-bold">
                        {{ $grade->subject->name ?? 'Mata Pelajaran' }}
                        <span style="font-size: 7.5pt; font-weight: normal; color: #64748b; display: block;">
                            Kode: {{ $grade->subject->code ?? '-' }}
                        </span>
                    </td>
                    <td class="text-center font-bold">
                        {{ $grade->score_knowledge !== null ? number_format($grade->score_knowledge, 1) : '-' }}
                    </td>
                    <td class="text-center font-bold">
                        {{ $grade->score_skill !== null ? number_format($grade->score_skill, 1) : '-' }}
                    </td>
                    <td class="text-center font-bold" style="font-size: 9pt;">
                        {{ number_format($final, 1) }}
                    </td>
                    <td class="text-center">
                        <span class="badge-pred pred-{{ $pred }}">{{ $pred }}</span>
                    </td>
                    <td style="font-size: 7.5pt; line-height: 1.25;">
                        {{ $grade->notes ?? 'Menunjukkan penguasaan kompetensi yang baik pada seluruh materi pembelajaran semester ini.' }}
                    </td>
                </tr>
            @empty
                {{-- Empty State: No grades recorded for the current semester --}}
                <tr>
                    <td colspan="7" class="text-center" style="padding: 16px; color: #94a3b8;">
                        Belum ada catatan nilai yang terinput untuk semester ini.
                    </td>
                </tr>
            @endforelse

            {{-- Summary Row: Overall Average Score across all graded subjects --}}
            @if($countSubjects > 0)
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="4" class="text-right" style="padding: 5px 8px;">Total Nilai / Rata-Rata:</td>
                    <td class="text-center font-bold">{{ number_format($totalScore / $countSubjects, 1) }}</td>
                    <td colspan="2" style="font-size: 8pt; color: #475569;">
                        Rata-Rata Capaian: <strong>{{ number_format($totalScore / $countSubjects, 1) }}</strong> (Dari {{ $countSubjects }} Mata Pelajaran)
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    {{-- Attendance Recap & Homeroom Teacher Remarks --}}
    <table class="grid-2">
        <tr>
            {{-- Attendance Summary Table (Sick, Excused, Unexcused) --}}
            <td style="width: 45%;">
                <div class="section-heading">Rekapitulasi Kehadiran</div>
                <table class="table-data" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>Keterangan Absensi</th>
                            <th style="width: 35%;">Jumlah Hari</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Sakit (S)</td>
                            <td class="text-center font-bold">{{ $attendancesSummary['sakit'] ?? 0 }} hari</td>
                        </tr>
                        <tr>
                            <td>Izin (I)</td>
                            <td class="text-center font-bold">{{ $attendancesSummary['izin'] ?? 0 }} hari</td>
                        </tr>
                        <tr>
                            <td>Tanpa Keterangan (A)</td>
                            <td class="text-center font-bold">{{ $attendancesSummary['alpha'] ?? 0 }} hari</td>
                        </tr>
                    </tbody>
                </table>
            </td>

            {{-- Automated Homeroom Teacher Notes based on average score threshold (>= 80) --}}
            <td style="width: 55%;">
                <div class="section-heading">Catatan Perkembangan Peserta Didik</div>
                <div class="notes-box">
                    @if($countSubjects > 0 && ($totalScore / $countSubjects) >= 80)
                        Ananda {{ $student->user->name ?? 'Siswa' }} menunjukkan prestasi dan kedisiplinan belajar yang sangat baik. Pertahankan semangat belajar, rasa ingin tahu yang tinggi, serta budi pekerti luhur di masa mendatang.
                    @else
                        Tingkatkan terus keaktifan belajar dan kedisiplinan kehadiran di kelas. Tetap semangat mengulang materi pelajaran yang belum dipahami secara tuntas.
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Official Three-Party Signatures (Parent/Guardian, Homeroom Teacher, Principal) --}}
    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                Orang Tua / Wali Siswa,
                <div class="sig-space"></div>
                <div class="sig-name">( ........................................ )</div>
            </td>
            <td>
                Wali Kelas,
                <div style="font-size: 7.5pt; color: #64748b;">{{ $student->classroom->name ?? 'Kelas' }}</div>
                <div class="sig-space"></div>
                <div class="sig-name">{{ $student->classroom->homeroomTeacher->user->name ?? ($student->classroom->homeroomTeacher->name ?? 'Wali Kelas') }}</div>
                <div class="sig-nip">NIP. {{ $student->classroom->homeroomTeacher->nip ?? '-' }}</div>
            </td>
            <td>
                {{ $school->city ?? 'Ditetapkan di Tempat' }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                Kepala Sekolah,
                <div class="sig-space">
                    @if(!empty($school->signature_path) && file_exists(storage_path('app/public/' . $school->signature_path)))
                        <img src="{{ storage_path('app/public/' . $school->signature_path) }}" alt="Tanda Tangan Kepala Sekolah">
                    @endif
                </div>
                <div class="sig-name">{{ $school->headmaster_name ?? 'Kepala Sekolah' }}</div>
                <div class="sig-nip">NIP. {{ $school->headmaster_nip ?? '-' }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
