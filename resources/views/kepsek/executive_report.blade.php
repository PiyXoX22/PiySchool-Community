{{--
    Monthly Executive Report View (Principal / Kepala Sekolah)
    Purpose: Standalone, print-ready monthly academic and operational summary sheet with official school letterhead and digital signature.
    Key variables:
      - $school: School model instance (name, logo, government_header, address, phone, email, signature_path, headmaster_name, headmaster_nip).
      - $month, $year, $monthNames, $periodLabel: Selected reporting month, year, dropdown options, and formatted period text.
      - $totalSiswa, $totalGuru, $totalKelas, $totalMapel: Active student, teacher, classroom, and subject counts.
      - $staffAttendancePct, $staffAttTotal, $staffAttPresent: Monthly staff attendance percentage and record counts.
      - $gradesCount, $avgGradeScore: Stored e-report grade count and school-wide average score.
      - $totalBooks, $borrowingsMonth, $totalDocuments, $incomingMonth, $outgoingMonth: Library and administration archive metrics.
    Main user actions:
      - Filter report by month and year, return to the dashboard, or print/save as PDF using the browser print dialog.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Eksekutif Bulanan — {{ $school->name }} ({{ $periodLabel }})</title>
    <script src="https://cdn.tailwindcss.com"></script>
    {{-- Print Stylesheet: hides action toolbar and strips sheet shadows/margins for clean PDF export --}}
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .report-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased p-4 sm:p-8">

    {{-- Action Toolbar: Back to Dashboard, Month/Year Filter Form & One-Click Print/PDF Button --}}
    <div class="no-print max-w-4xl mx-auto mb-5 bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('dashboard') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                &larr; Kembali ke Dashboard
            </a>
            {{-- Reporting Period Filter Form --}}
            <form method="GET" action="{{ route('kepsek.executive-report') }}" class="flex items-center gap-2">
                <select name="month" class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold">
                    @foreach($monthNames as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected($month === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
                <input type="number" name="year" value="{{ $year }}" min="2020" max="2100"
                    class="w-24 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold">
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-sm">
                    Tampilkan
                </button>
            </form>
        </div>

        <button type="button" onclick="window.print()"
            class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold shadow-sm transition">
            Cetak / Simpan PDF (Siap Rapat)
        </button>
    </div>

    {{-- Official Printable Report Sheet --}}
    <div class="report-sheet max-w-4xl mx-auto bg-white border border-slate-200 rounded-2xl p-8 sm:p-10 shadow-lg">
        {{-- Official School Letterhead (Logo, Government Header & Contact Info) --}}
        <div class="flex items-center gap-5 pb-5 border-b-4 border-double border-slate-900">
            <div class="w-16 h-16 shrink-0 flex items-center justify-center">
                @if($school->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->logo))
                    <img src="{{ asset('storage/' . $school->logo) }}" alt="Logo {{ $school->name }}" class="w-16 h-16 object-contain">
                @else
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo" class="w-14 h-14 object-contain">
                @endif
            </div>
            <div class="flex-1 text-center">
                @if($school->government_header)
                    <p class="text-xs font-bold uppercase tracking-widest text-slate-600">{{ $school->government_header }}</p>
                @endif
                <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-slate-900">{{ $school->name }}</h1>
                <p class="text-xs text-slate-600 mt-0.5">
                    {{ $school->address ?: 'Alamat institusi belum dilengkapi' }}
                    {{ $school->phone ? ' • Telp/WA: ' . $school->phone : '' }}
                    {{ $school->email ? ' • Email: ' . $school->email : '' }}
                </p>
            </div>
        </div>

        {{-- Report Title & Print Timestamp --}}
        <div class="text-center my-6">
            <h2 class="text-base sm:text-lg font-extrabold uppercase tracking-wide text-slate-900">
                Laporan Eksekutif Akademik &amp; Operasional Sekolah
            </h2>
            <p class="text-xs font-semibold text-slate-500 mt-1">
                Periode: {{ $periodLabel }} &bull; Dicetak pada {{ now()->translatedFormat('d F Y, H:i') }} WIB
            </p>
        </div>

        {{-- Section 1: School Population, Class Groups & Human Resources Stats Cards --}}
        <div class="mb-6">
            <h3 class="text-xs font-black uppercase tracking-wider text-blue-700 border-b border-slate-200 pb-1.5 mb-3">
                1. Ringkasan Populasi, Rombel &amp; SDM Sekolah
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Siswa Aktif</span>
                    <strong class="text-lg font-black text-slate-900">{{ number_format($totalSiswa) }}</strong>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Dewan Guru Aktif</span>
                    <strong class="text-lg font-black text-slate-900">{{ number_format($totalGuru) }}</strong>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Rombel / Mapel</span>
                    <strong class="text-lg font-black text-slate-900">{{ number_format($totalKelas) }} / {{ number_format($totalMapel) }}</strong>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Kehadiran Staf ({{ $periodLabel }})</span>
                    <strong class="text-lg font-black text-emerald-700">
                        {{ $staffAttendancePct !== null ? $staffAttendancePct . '%' : 'Belum ada data' }}
                    </strong>
                    @if($staffAttTotal > 0)
                        <span class="block text-[10px] text-slate-400">{{ $staffAttPresent }}/{{ $staffAttTotal }} catatan hadir</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Section 2: Academic & E-Report Grading Summary Table --}}
        <div class="mb-6">
            <h3 class="text-xs font-black uppercase tracking-wider text-emerald-700 border-b border-slate-200 pb-1.5 mb-3">
                2. Ringkasan Akademik &amp; Penilaian E-Rapor
            </h3>
            <table class="w-full text-xs border-collapse border border-slate-200">
                <tbody>
                    <tr class="border-b border-slate-200">
                        <td class="p-3 font-semibold bg-slate-50 w-1/2">Total Mata Pelajaran Aktif</td>
                        <td class="p-3 font-mono font-bold text-right text-slate-800">{{ number_format($totalMapel) }} Mapel</td>
                    </tr>
                    <tr class="border-b border-slate-200">
                        <td class="p-3 font-semibold bg-slate-50">Total Rekam Nilai Rapor Tersimpan</td>
                        <td class="p-3 font-mono font-bold text-right text-blue-700">{{ number_format($gradesCount) }} Nilai</td>
                    </tr>
                    <tr>
                        <td class="p-3 font-semibold bg-slate-50">Rata-Rata Nilai Akhir Sekolah</td>
                        <td class="p-3 font-mono font-bold text-right text-emerald-700">
                            {{ $gradesCount > 0 ? number_format($avgGradeScore, 1) : 'Belum ada nilai' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Section 3: Library Circulation & Administration (TU) Digital Archive Metrics --}}
        <div class="mb-8">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-700 border-b border-slate-200 pb-1.5 mb-3">
                3. Operasional Perpustakaan &amp; Arsip Tata Usaha ({{ $periodLabel }})
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Koleksi Perpustakaan</span>
                    <strong class="text-base font-black text-slate-900">{{ number_format($totalBooks) }} Judul Buku</strong>
                    <span class="block text-[11px] text-slate-500">{{ number_format($borrowingsMonth) }} peminjaman bulan ini</span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Arsip Digital Sekolah</span>
                    <strong class="text-base font-black text-slate-900">{{ number_format($totalDocuments) }} Dokumen</strong>
                    <span class="block text-[11px] text-slate-500">Tersimpan di repositori arsip TU</span>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                    <span class="text-slate-500 block">Surat Masuk &amp; Keluar</span>
                    <strong class="text-base font-black text-slate-900">{{ number_format($incomingMonth) }} Masuk / {{ number_format($outgoingMonth) }} Keluar</strong>
                    <span class="block text-[11px] text-slate-500">Periode {{ $periodLabel }}</span>
                </div>
            </div>
        </div>

        {{-- Approval & Principal Digital Signature Block --}}
        <div class="flex justify-end pt-4">
            <div class="text-center min-w-[240px] text-xs">
                <p class="text-slate-600">Disahkan secara elektronik pada {{ now()->translatedFormat('d F Y') }}</p>
                <p class="font-bold text-slate-900 mt-1">Kepala Sekolah,</p>
                <div class="h-20 flex items-center justify-center my-2">
                    @if($school->signature_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->signature_path))
                        <img src="{{ asset('storage/' . $school->signature_path) }}" alt="TTD Kepala Sekolah" class="max-h-16 object-contain">
                    @else
                        <span class="text-[11px] italic text-slate-400">(Tanda tangan digital belum diatur di Pengaturan Institusi)</span>
                    @endif
                </div>
                <p class="font-extrabold text-slate-900 underline">{{ $school->headmaster_name ?: 'Kepala Sekolah' }}</p>
                @if($school->headmaster_nip)
                    <p class="text-[11px] text-slate-500 font-mono">NIP. {{ $school->headmaster_nip }}</p>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
