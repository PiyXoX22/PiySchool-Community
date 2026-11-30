{{--
    Roles & Permissions Management Page (RBAC Index)
    Purpose: Displays system default and custom school roles along with their assigned module permissions and user counts.
    Key Variables:
      - $roles: Collection/Paginator of Role models with eager-loaded permissions, school, and users_count.
      - $permissions: Collection of all Permission models used inside the edit modal.
      - $stats: Summary metrics array ('total_roles', 'global_roles', 'custom_roles').
      - $permissionMap / $formatPerm: Permission icon, label, and description lookup helpers.
    Main User Actions:
      - Review role counts in the summary cards.
      - Navigate to create a new custom role.
      - Open the Alpine.js edit modal to update a role's name and permission checkboxes.
      - Delete non-core custom roles with confirmation.
--}}
@extends('layouts.app')

@section('content')
    @php
        // Dictionary mapping permission slugs to SVG icon paths, readable labels, and descriptions
        $permissionMap = [
            'manage-users' => [
                'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z', 
                'label' => 'Kelola Pengguna', 
                'desc' => 'Dapat menambah, mengubah akun, mengatur sandi, atau menghapus data pengguna.'
            ],
            'manage-roles' => [
                'icon' => 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z', 
                'label' => 'Atur Jabatan & Hak Akses', 
                'desc' => 'Dapat membuat jabatan baru dan mengatur izin akses tombol atau modul sistem.'
            ],
            'view-reports' => [
                'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z', 
                'label' => 'Melihat Laporan & Statistik', 
                'desc' => 'Dapat mengakses grafik perkembangan, rekapitulasi data, dan laporan eksekutif.'
            ],
            'manage-academic' => [
                'icon' => 'M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41c-.024-2.116-.188-4.22-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M12 13.489v6.528', 
                'label' => 'Kelola Akademik & Nilai', 
                'desc' => 'Dapat menginput nilai siswa, mengelola kurikulum, e-Rapor, dan jadwal belajar.'
            ],
            'manage-library' => [
                'icon' => 'M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18c-2.305 0-4.408.867-6 2.292m0-14.25v14.25',
                'label' => 'Kelola Perpustakaan',
                'desc' => 'Dapat mengelola katalog buku, anggota, dan sirkulasi peminjaman perpustakaan.'
            ],
            'manage-arsip' => [
                'icon' => 'm20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z',
                'label' => 'Kelola Arsip & Surat TU',
                'desc' => 'Dapat mengelola dokumen arsip sekolah, surat masuk, dan surat keluar TU.'
            ]
        ];

        // Resolve permission display metadata or fall back to a formatted slug label
        $formatPerm = function($name) use ($permissionMap) {
            if (isset($permissionMap[$name])) {
                return $permissionMap[$name];
            }
            $clean = str_replace(['.', '-', '_'], ' ', $name);
            return [
                'icon' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
                'label' => ucwords($clean),
                'desc' => 'Izin operasional modul ' . $clean . '.'
            ];
        };
    @endphp

    {{-- Main Alpine.js Role Management Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300" x-data="roleManager()">

        {{-- Page Header & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Manajemen Jabatan &amp; Hak Akses
                </h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    RBAC Sekolah
                </span>
            </div>

            {{-- Breadcrumb Trail --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Jabatan &amp; Peran
                </span>
            </div>
        </div>

        {{-- Summary Statistics Cards (Total, System Default, Custom Roles) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">Total Jabatan</span>
                <span class="text-2xl font-bold text-slate-900 dark:text-white mt-1 block">{{ $stats['total_roles'] ?? $roles->count() }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Semua peran terdaftar</span>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">Bawaan Sistem</span>
                <span class="text-2xl font-bold text-slate-900 dark:text-white mt-1 block">{{ $stats['global_roles'] ?? 0 }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Jabatan standar PiySchool Community</span>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider block">Jabatan Kustom</span>
                <span class="text-2xl font-bold text-slate-900 dark:text-white mt-1 block">{{ $stats['custom_roles'] ?? 0 }}</span>
                <span class="text-[11px] text-slate-400 mt-1 block">Dibuat khusus untuk sekolah ini</span>
            </div>
        </div>

        {{-- Main Roles Data Table Card --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Table Card Header & Create Role CTA --}}
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                        :class="accentClasses[accentColor].activeBg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" :class="accentClasses[accentColor].text"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-2xl font-semibold text-slate-900 dark:text-slate-100 leading-none">
                            Daftar Jabatan &amp; Wewenang
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Kelola kelompok hak akses wewenang pengguna di sekolah Anda.
                        </p>
                    </div>
                </div>

                {{-- Create New Role Button --}}
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('roles.create') }}"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95 cursor-pointer"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                        </svg>
                        <span>Tambah Jabatan Baru</span>
                    </a>
                </div>
            </div>

            {{-- Roles Data Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">
                                No
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">
                                Nama Jabatan / Peran
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">
                                Lingkup Jabatan
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider">
                                Hak Akses &amp; Izin Modul
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Pengguna
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-xs sm:text-sm">
                        @forelse($roles as $index => $role)
                            @php
                                // Identify built-in core roles, current role permission slugs, and global vs. school-specific scope
                                $isCore = in_array($role->name, ['Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru', 'Student', 'Siswa', 'Parent', 'Pustakawan', 'Petugas Arsip'], true);
                                $rolePermNames = $role->permissions->pluck('name')->toArray();
                                $isGlobalRole = empty($role->school_id);
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                {{-- Row Number --}}
                                <td class="px-5 py-4 text-center font-medium text-slate-400">
                                    {{ $index + 1 }}
                                </td>

                                {{-- Role Name & Core/Custom Badge --}}
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 dark:text-white text-sm">
                                            {{ $role->name }}
                                        </span>
                                        @if($isCore)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
                                                Inti Sistem
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 border border-blue-200/50 dark:border-blue-800/40">
                                                Kustom
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-slate-400 mt-0.5 block">
                                        ID Peran: #{{ $role->id }}
                                    </span>
                                </td>

                                {{-- Role Scope (System-Wide vs. School-Specific) --}}
                                <td class="px-5 py-4">
                                    @if($isGlobalRole)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                            <x-heroicon-o-building-office class="w-3.5 h-3.5" />
                                            <span>Bawaan Sistem (Semua Sekolah)</span>
                                        </span>
                                    @else
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                                <x-heroicon-o-building-library class="w-4 h-4" />
                                            </div>
                                            <div>
                                                <span class="font-semibold text-slate-800 dark:text-slate-200 block">
                                                    {{ $role->school->name ?? ('Sekolah #' . $role->school_id) }}
                                                </span>
                                                @if($role->school)
                                                    <span class="text-[11px] text-slate-400 block font-mono">
                                                        Kode: {{ $role->school->code }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                {{-- Assigned Module Permissions --}}
                                <td class="px-5 py-4 max-w-md">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse($role->permissions as $p)
                                            @php $pInfo = $formatPerm($p->name); @endphp
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700"
                                                title="{{ $pInfo['desc'] }}">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                {{ $pInfo['label'] }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">
                                                Belum ada izin khusus.
                                            </span>
                                        @endforelse
                                    </div>
                                </td>

                                {{-- Assigned Users Count --}}
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                        {{ $role->users_count ?? 0 }} Pengguna
                                    </span>
                                </td>

                                {{-- Row Actions (Edit Modal & Delete for Custom Roles) --}}
                                <td class="px-5 py-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        {{-- Edit Role Permissions Button --}}
                                        <button type="button"
                                            @click="openEditModal({{ $role->id }}, {{ json_encode($role->name) }}, {{ json_encode($rolePermNames) }})"
                                            class="p-2 text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-950/30 transition cursor-pointer"
                                            title="Ubah Hak Akses">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/>
                                            </svg>
                                        </button>

                                        {{-- Delete Custom Role Form (Disabled for built-in core roles) --}}
                                        @if(!$isCore)
                                            <form action="{{ route('roles.destroy', $role->id) }}" method="POST"
                                                onsubmit="return confirm('Apakah Anda yakin ingin menghapus jabatan {{ $role->name }}?');"
                                                class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="p-2 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer"
                                                    title="Hapus Jabatan">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            {{-- Empty State when no roles exist --}}
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <div class="w-16 h-16 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center mx-auto text-slate-400 mb-3">
                                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                                    </div>
                                    <h3 class="text-sm font-bold text-slate-800 dark:text-white mb-1">Tidak Ada Jabatan Ditemukan</h3>
                                    <p class="text-xs text-slate-500 max-w-sm mx-auto mb-4">Belum ada kelompok jabatan untuk kriteria sekolah ini.</p>
                                    <button type="button" @click="openCreateModal()" class="px-4 py-2 text-xs font-semibold text-white rounded-xl shadow-sm cursor-pointer" :class="accentClasses[accentColor].bg">
                                        Tambah Jabatan Baru
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Links --}}
            @if(isset($roles) && method_exists($roles, 'hasPages') && $roles->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
                    {{ $roles->links() }}
                </div>
            @endif
        </div>

        {{-- Edit Role & Permissions Modal (Teleported to Body) --}}
        <template x-teleport="body">
            <div x-show="showEditModal"
                x-cloak
                class="fixed inset-0 z-[100] overflow-y-auto"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0">
                
                <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                    {{-- Modal Backdrop --}}
                    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"
                        @click="showEditModal = false" aria-hidden="true"></div>

                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    {{-- Modal Dialog Panel --}}
                    <div class="relative inline-block align-middle bg-white dark:bg-slate-900 rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-2xl w-full border border-slate-200 dark:border-slate-800 z-10"
                        x-show="showEditModal"
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
                        
                        <form :action="'{{ url('roles') }}/' + editingRoleId" method="POST">
                            @csrf
                            @method('PUT')
                            {{-- Modal Header --}}
                            <div class="p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0"
                                        :class="accentClasses[accentColor].activeBg">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" :class="accentClasses[accentColor].text" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                            <span>Ubah Jabatan:</span>
                                            <span class="text-blue-600 dark:text-blue-400 font-mono" x-text="editingRoleName"></span>
                                        </h3>
                                        <p class="text-xs text-slate-500 mt-0.5">Sesuaikan nama kelompok dan centang izin hak akses yang diberikan.</p>
                                    </div>
                                </div>
                                <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>

                            {{-- Modal Body (Role Name & Permission Checkboxes) --}}
                            <div class="p-6 space-y-5 max-h-[65vh] overflow-y-auto">
                                {{-- Role Name Input --}}
                                <div>
                                    <label for="edit_role_name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Nama Jabatan / Peran <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name" id="edit_role_name" x-model="editingRoleName" required
                                        class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                                </div>

                                {{-- Module Permission Checkboxes --}}
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                        Izin &amp; Hak Akses Modul
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach($permissions as $perm)
                                            @php $pInfo = $formatPerm($perm->name); @endphp
                                            <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50 cursor-pointer transition select-none">
                                                <input type="checkbox" name="permissions[]" value="{{ $perm->name }}"
                                                    :checked="editingRolePerms.includes('{{ $perm->name }}')"
                                                    class="mt-1 w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300 dark:border-slate-600">
                                                <div class="text-xs">
                                                    <strong class="text-slate-800 dark:text-slate-200 block font-semibold leading-tight">{{ $pInfo['label'] }}</strong>
                                                    <span class="text-slate-500 dark:text-slate-400 mt-0.5 block leading-normal">{{ $pInfo['desc'] }}</span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Modal Footer Actions --}}
                            <div class="p-4 sm:p-6 bg-slate-50 dark:bg-slate-800/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-3">
                                <button type="button" @click="showEditModal = false"
                                    class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                    class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white shadow-sm transition cursor-pointer"
                                    :class="accentClasses[accentColor].bg">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Alpine.js Role Manager Component Script --}}
    @push('scripts')
    <script>
        // Alpine.js component managing modal visibility and selected role state for editing
        function roleManager() {
            return {
                // Modal visibility & selected role state
                showCreateModal: false,
                showEditModal: false,
                modalSchoolId: 'global',
                editingRoleId: null,
                editingRoleName: '',
                editingRolePerms: [],

                // Open the create-role modal with an optional default school scope
                openCreateModal(defaultSchool = 'global') {
                    this.modalSchoolId = defaultSchool;
                    this.showCreateModal = true;
                },

                // Populate edit modal fields with the selected role's ID, name, and permission array
                openEditModal(id, name, perms) {
                    this.editingRoleId = id;
                    this.editingRoleName = name || '';
                    this.editingRolePerms = Array.isArray(perms) ? perms : [];
                    this.showEditModal = true;
                }
            };
        }
    </script>
    @endpush
@endsection