{{--
    Create Role & Permissions Page
    Purpose: Form page for creating a new custom school role (RBAC) and assigning module permissions.
    Key Variables:
      - $permissions: Collection of Permission models available for assignment.
      - $permissionMap: Associative array mapping known permission slugs to friendly labels and descriptions.
      - $formatPerm: Closure returning label and description for a permission slug (with fallback formatting).
    Main User Actions:
      - Enter a custom role name.
      - Select one or more module permission checkboxes.
      - Submit the form to create the role or cancel back to the roles index.
--}}
@extends('layouts.app')
@section('title', 'Tambah Jabatan & Peran Baru')

@section('content')
@php
    // Human-readable permission labels and descriptions for known system permission keys
    $permissionMap = [
        'manage-users' => [
            'label' => 'Kelola Pengguna',
            'desc' => 'Dapat menambah, mengubah akun, mengatur sandi, atau menghapus data pengguna.'
        ],
        'manage-roles' => [
            'label' => 'Atur Jabatan & Hak Akses',
            'desc' => 'Dapat membuat jabatan baru dan mengatur izin akses tombol atau modul sistem.'
        ],
        'view-reports' => [
            'label' => 'Melihat Laporan & Statistik',
            'desc' => 'Dapat mengakses grafik perkembangan, rekapitulasi data, dan laporan eksekutif.'
        ],
        'manage-academic' => [
            'label' => 'Kelola Akademik & Nilai',
            'desc' => 'Dapat menginput nilai siswa, mengelola kurikulum, e-Rapor, dan jadwal belajar.'
        ],
        'manage-library' => [
            'label' => 'Kelola Perpustakaan',
            'desc' => 'Dapat mengelola katalog buku, anggota, dan sirkulasi peminjaman perpustakaan.'
        ],
        'manage-arsip' => [
            'label' => 'Kelola Arsip & Surat TU',
            'desc' => 'Dapat mengelola dokumen arsip sekolah, surat masuk, dan surat keluar TU.'
        ],
    ];

    // Helper closure to resolve friendly label/description or generate a fallback from the slug
    $formatPerm = function($name) use ($permissionMap) {
        if (isset($permissionMap[$name])) {
            return $permissionMap[$name];
        }
        $clean = str_replace(['-', '_'], ' ', $name);
        return [
            'label' => ucwords($clean),
            'desc' => 'Hak akses modul fungsional ' . $clean . '.'
        ];
    };
@endphp

<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-4xl mx-auto font-sans">

    {{-- Page Header & Breadcrumb Navigation --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Tambah Kelompok Jabatan Baru</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tentukan nama jabatan kustom sekolah dan rincian izin modul sistem.</p>
        </div>

        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
            <a href="{{ route('dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <a href="{{ route('roles.index') }}" class="hover:text-primary transition-colors">Jabatan &amp; Peran</a>
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="font-semibold text-slate-800 dark:text-slate-200">Tambah</span>
        </div>
    </div>

    {{-- Role Creation Form Card --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
        {{-- Card Header with Back Link --}}
        <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center" :class="accentClasses[accentColor].activeBg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" :class="accentClasses[accentColor].text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-white">Formulir Kelompok Jabatan</h2>
                    <p class="text-xs text-slate-400">Pastikan hak akses modul disesuaikan dengan tanggung jawab kerja pemegang peran.</p>
                </div>
            </div>
            <a href="{{ route('roles.index') }}" class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                &larr; Kembali
            </a>
        </div>

        <form action="{{ route('roles.store') }}" method="POST" class="p-6 space-y-6 text-xs">
            @csrf

            {{-- Role Name Input Field --}}
            <div>
                <label for="create_role_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                    Nama Jabatan / Peran <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="name" id="create_role_name" value="{{ old('name') }}" required
                    placeholder="Contoh: Wakil Kurikulum, Staf Laboratorium, Koordinator Perpustakaan"
                    class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                @error('name')
                    <p class="text-rose-500 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Module Permissions Checkbox Grid --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    Izin &amp; Hak Akses Modul
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($permissions as $perm)
                        @php $pInfo = $formatPerm($perm->name); @endphp
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer transition select-none">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->name }}"
                                class="mt-0.5 w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300 dark:border-slate-600">
                            <div class="text-xs">
                                <strong class="text-slate-800 dark:text-slate-200 block font-semibold leading-tight">{{ $pInfo['label'] }}</strong>
                                <span class="text-slate-500 dark:text-slate-400 mt-0.5 block leading-normal">{{ $pInfo['desc'] }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Form Action Buttons --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('roles.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-white font-bold transition-all shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95" :class="accentClasses[accentColor].bg">
                    Simpan Jabatan Baru
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
