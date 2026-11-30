{{-- 
    View: app\Modules\Academic\Views\staff_attendances\index.blade.php
    Purpose: Listing page for staff attendances in the Academic module (table, search, pagination and row actions).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')
@section('title', 'Presensi Guru & Karyawan')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')
<div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

    {{-- Header Atas (Judul Utama & Breadcrumb di Sisi Kanan) --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Presensi Pegawai</h1>
        </div>

        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">Dashboard</a>
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Presensi Pegawai</span>
        </div>
    </div>

    {{-- Card Header Banner --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl shadow-sm mb-6 overflow-hidden transition-colors duration-300 animate-fade-in">
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-all duration-300"
                     :class="accentClasses[accentColor].activeBg">
                    <svg class="w-6 h-6" :class="accentClasses[accentColor].text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">Presensi Guru &amp; Karyawan</h2>
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">Rekap kehadiran harian dewan guru, staf TU, dan karyawan sekolah.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ url('/export/pdf/universal?model=StaffAttendance') }}"
                    data-queue-export="true"
                    data-export-title="Rekapitulasi Presensi Pegawai & Guru (PDF)"
                    class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                    :class="accentClasses[accentColor].bg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <span>Cetak PDF</span>
                </a>
                {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                <form action="{{ route('staff-attendances.self-checkin') }}" method="POST">
                    {{-- CSRF token: protects this form against cross-site request forgery. --}}
                    @csrf
                    <button type="submit" class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95 bg-emerald-600 hover:bg-emerald-700">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Check-In Mandiri</span>
                    </button>
                </form>
            </div>
        </div>
    </div>


    {{-- Stats Cards Harian --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Pegawai</span>
            <span class="text-xl font-extrabold text-slate-800 dark:text-slate-100 mt-1 block">{{ $summary['total'] }}</span>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider block">Hadir Tepat</span>
            <span class="text-xl font-extrabold text-emerald-600 mt-1 block">{{ $summary['present'] }}</span>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold text-amber-500 uppercase tracking-wider block">Terlambat</span>
            <span class="text-xl font-extrabold text-amber-500 mt-1 block">{{ $summary['late'] }}</span>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold text-blue-500 uppercase tracking-wider block">Izin / Sakit</span>
            <span class="text-xl font-extrabold text-blue-500 mt-1 block">{{ $summary['permission'] + $summary['sick'] }}</span>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold text-red-500 uppercase tracking-wider block">Alpha (Alpa)</span>
            <span class="text-xl font-extrabold text-red-500 mt-1 block">{{ $summary['absent'] }}</span>
        </div>
        <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm text-center">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Belum Absen</span>
            <span class="text-xl font-extrabold text-slate-400 mt-1 block">{{ $summary['unrecorded'] }}</span>
        </div>
    </div>

    {{-- Filter Tanggal & Form Input Masal --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Daftar Kehadiran Pegawai Hari Ini</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tanggal: <strong class="text-slate-700 dark:text-slate-300">{{ date('d F Y', strtotime($date)) }}</strong></p>
            </div>

            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
            <form method="GET" action="{{ route('staff-attendances.index') }}" class="flex items-center gap-2">
                <input type="date" name="date" value="{{ $date }}"
                    class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200">
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-white transition-all duration-200 shadow-sm hover:shadow-md hover:-translate-y-0.5 active:scale-95" :class="accentClasses[accentColor].bg">
                    Pilih Tanggal
                </button>
            </form>
        </div>

        @php
            $canManage = in_array(session('role'), ['Kepala Sekolah', 'Admin', 'Tata Usaha', 'Super Admin', 'Owner', 'Yayasan']);
        @endphp

        {{-- Form: submits the entered data to the controller route in the action attribute. --}}
        <form action="{{ route('staff-attendances.batch') }}" method="POST" id="staff-attendance-batch-form">
            {{-- CSRF token: protects this form against cross-site request forgery. --}}
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">

            @if($canManage && $users->isNotEmpty())
                <div class="px-5 py-3 bg-emerald-50/60 dark:bg-emerald-950/20 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs text-slate-600 dark:text-slate-300">
                        Isi status seluruh pegawai dalam 1 klik lalu sesuaikan yang izin/sakit saja.
                    </span>
                    <button type="button" onclick="window.markAllStaffPresent && window.markAllStaffPresent()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition active:scale-95">
                        <x-heroicon-o-check-circle class="w-4 h-4" />
                        1-Klik Semua Pegawai Hadir (07:00)
                    </button>
                </div>
                <script>
                    // Global helper exposed on window: markAllStaffPresent.
                    window.markAllStaffPresent = function () {
                        document.querySelectorAll('#staff-attendance-batch-form select[name^="attendance["]').forEach(function (sel) {
                            sel.value = 'present';
                        });
                        document.querySelectorAll('#staff-attendance-batch-form input[name^="check_in["]').forEach(function (inp) {
                            if (!inp.value) inp.value = '07:00';
                        });
                    };
                </script>
            @endif

            <div class="overflow-x-auto">
                {{-- Data table: one row is rendered for each record. --}}
                <table class="w-full text-left border-collapse">
                    {{-- Table header: column titles. --}}
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-slate-800 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider bg-slate-50/50 dark:bg-slate-800/30">
                            <th class="px-5 py-3">Nama Guru / Pegawai</th>
                            <th class="px-5 py-3">Jabatan / Role</th>
                            <th class="px-5 py-3 text-center">Jam Masuk</th>
                            <th class="px-5 py-3 text-center">Status Kehadiran</th>
                            <th class="px-5 py-3">Keterangan / Alasan</th>
                        </tr>
                    </thead>
                    {{-- Table body: rows are generated from the collection passed by the controller. --}}
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                        {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                        @forelse($users as $user)
                            @php
                                $att = $attendances->get($user->id);
                                $currentStatus = $att?->status ?? 'present';
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                                <td class="px-5 py-3.5">
                                    <span class="font-bold text-slate-800 dark:text-slate-200 block">{{ $user->name }}</span>
                                    <span class="text-[11px] text-slate-400">{{ $user->email }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                        {{ $user->roles->first()?->name ?? 'Pegawai' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center font-mono">
                                    @if($canManage)
                                        <input type="time" name="check_in[{{ $user->id }}]" value="{{ $att?->check_in_time ? substr($att->check_in_time, 0, 5) : '07:00' }}"
                                            class="px-2 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono text-center">
                                    @else
                                        {{ $att?->check_in_time ? substr($att->check_in_time, 0, 5) : '-' }}
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if($canManage)
                                        <select name="attendance[{{ $user->id }}]"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            <option value="present" {{ $currentStatus === 'present' ? 'selected' : '' }}>Hadir</option>
                                            <option value="late" {{ $currentStatus === 'late' ? 'selected' : '' }}>Terlambat</option>
                                            <option value="sick" {{ $currentStatus === 'sick' ? 'selected' : '' }}>Sakit</option>
                                            <option value="permission" {{ $currentStatus === 'permission' ? 'selected' : '' }}>Izin</option>
                                            <option value="absent" {{ $currentStatus === 'absent' ? 'selected' : '' }}>Alpa (Denda)</option>
                                        </select>
                                    @else
                                        @if($currentStatus === 'present')
                                            <span class="text-emerald-600 font-bold">Hadir</span>
                                        @elseif($currentStatus === 'late')
                                            <span class="text-amber-500 font-bold">Terlambat</span>
                                        @elseif($currentStatus === 'sick')
                                            <span class="text-blue-500 font-bold">Sakit</span>
                                        @elseif($currentStatus === 'permission')
                                            <span class="text-purple-500 font-bold">Izin</span>
                                        @else
                                            <span class="text-red-500 font-bold">Alpa</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($canManage)
                                        <input type="text" name="notes[{{ $user->id }}]" value="{{ $att?->notes }}" placeholder="Keterangan dinas luar/izin..."
                                            class="w-full px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs">
                                    @else
                                        <span class="text-slate-500">{{ $att?->notes ?: '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        {{-- Empty state: shown when there are no records to display. --}}
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-slate-400">
                                    Tidak ada data guru atau karyawan aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @if(isset($users) && method_exists($users, 'hasPages') && $users->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                    {{-- Pagination links (keep the current search/sort query string). --}}
                    {{ $users->links() }}
                </div>
            @endif

            </div>

            @if($canManage && $users->count() > 0)
                <div class="p-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                    <button type="submit" class="flex items-center justify-center gap-2 px-5 h-10 rounded-xl text-xs sm:text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Simpan Presensi Pegawai</span>
                    </button>
                </div>
            @endif
        </form>
    </div>

</div>
@endsection
