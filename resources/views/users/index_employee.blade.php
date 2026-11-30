{{--
    View: Employee & Staff Directory (users/index_employee.blade.php)
    Purpose: Displays a searchable, sortable, and paginated directory of school employees and administrative staff.
    Key Variables:
      - $employees: LengthAwarePaginator of User records (with `roles` loaded) for the current page.
      - session('credential_card'): Optional flashed array containing title, email, password, WhatsApp message, and WA URL after a quick-create or password reset.
      - session('role'): Current logged-in user's active role string used to gate privileged quick-staff and password-reset actions.
      - accentClasses[accentColor]: Alpine.js theme accent configuration inherited from layouts.app.
    Main User Actions:
      - Search employees by name or email and reset filters.
      - Sort table rows by full name or account status.
      - Quick-create a core staff account via the 1-click modal or navigate to the full create/edit forms.
      - Reset an employee's password (1-click) and copy or send credentials via WhatsApp.
      - Delete an employee record with confirmation, and navigate between paginated pages.
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container (Alpine.js state controls the Quick Staff modal and clipboard copy feedback) --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300" x-data="{ quickStaffModal: false, copiedStaff: false }">

        {{-- 1-Click Credential Card Banner (Displayed after a password reset or quick staff creation) --}}
        @if(session('credential_card'))
            @php
                // Extract the flashed credential summary array for cleaner template rendering.
                $cc = session('credential_card');
            @endphp
            <div class="mb-6 bg-emerald-50/90 dark:bg-emerald-950/30 border-2 border-emerald-300 dark:border-emerald-800 rounded-2xl p-5 space-y-3 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-extrabold text-emerald-900 dark:text-emerald-200">{{ $cc['title'] }}</h3>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400">Email: <strong class="font-mono">{{ $cc['email'] }}</strong> &bull; Sandi Baru: <strong class="font-mono text-rose-600 dark:text-rose-400">{{ $cc['password'] }}</strong></p>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="navigator.clipboard?.writeText(@js($cc['message'])); copiedStaff = true; setTimeout(() => copiedStaff = false, 2000)"
                            class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold">
                            <span x-text="copiedStaff ? 'Tersalin!' : 'Salin Pesan WA'"></span>
                        </button>
                        <a href="{{ $cc['wa_url'] }}" target="_blank" rel="noopener noreferrer"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                            <i class="fa-brands fa-whatsapp mr-1"></i> Kirim via WA
                        </a>
                    </div>
                </div>
            </div>
        @endif

        {{-- Page Header (Main Title & Breadcrumb Navigation) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Karyawan & Staf</h1>
            </div>

            {{-- Breadcrumb Navigation --}}
            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Karyawan
                </span>
            </div>
        </div>



        {{-- Main Directory Card Container --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300 animate-fade-in">

            {{-- Card Header (Section Icon, Title & Creation Actions) --}}
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    {{-- Section Icon Badge --}}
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
                            Data Karyawan & Staf
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                            Kelola data staf operasional, administrasi, dan petugas sekolah.
                        </p>
                    </div>
                </div>

                {{-- Header Action Buttons (1-Click Quick Staff Modal & Standard Add Form) --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    @if(in_array(session('role'), ['Kepala Sekolah', 'Owner', 'Yayasan', 'Admin', 'Super Admin']))
                        <button type="button" @click="quickStaffModal = true"
                            class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-md">
                            <i class="fa-solid fa-bolt"></i>
                            <span>+ Staf Inti Cepat (1-Klik)</span>
                        </button>
                    @endif
                    <a href="{{ route('users.create-employee') }}"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                        </svg>
                        <span>Tambah</span>
                    </a>
                </div>
            </div>

            {{-- Search & Filter Form Panel --}}
            <div class="p-5 bg-slate-50/50 dark:bg-slate-800/10 border-b border-slate-100 dark:border-slate-800">
                <form method="GET" action="{{ route('users.index-employee') }}">
                    <div class="flex gap-3">
                        <div class="relative w-full max-w-xs">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400 dark:text-slate-500">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.604 10.604Z" />
                                </svg>
                            </span>
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="Cari nama atau email..."
                                class="w-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl py-2 pl-9 pr-4 text-xs text-slate-600 dark:text-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                        </div>
                        <button type="submit"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-xl transition">
                            Cari
                        </button>
                        @if(request('search'))
                            <a href="{{ route('users.index-employee') }}"
                                class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Employee Data Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider w-16 text-center">
                                No
                            </th>

                            {{-- Sortable Column Header: Full Name --}}
                            <th class="px-5 py-3.5 text-xs font-bold tracking-wider text-center">
                                <a href="{{ route('users.index-employee', array_merge(request()->except('page'), [
                                    'sort' => 'name',
                                    'direction' => request('sort') == 'name' && request('direction') == 'asc' ? 'desc' : 'asc'
                                ])) }}" class="group inline-flex items-center justify-center gap-1.5 transition mx-auto"
                                    :class="accentColor && '{{ request('sort') }}' == 'name' ? accentClasses[accentColor].text : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'">
                                    <span>Nama Lengkap</span>
                                    @if(request('sort') == 'name')
                                        @if(request('direction') == 'asc')
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        @endif
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 15 3.75 3.75L15.75 15m-7.5-6 3.75-3.75L15.75 9" />
                                        </svg>
                                    @endif
                                </a>
                            </th>

                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Email
                            </th>

                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center">
                                Hak Akses (Role)
                            </th>

                            {{-- Sortable Column Header: Account Status --}}
                            <th class="px-5 py-3.5 text-xs font-bold tracking-wider text-center">
                                <a href="{{ route('users.index-employee', array_merge(request()->except('page'), [
                                    'sort' => 'status',
                                    'direction' => request('sort') == 'status' && request('direction') == 'asc' ? 'desc' : 'asc'
                                ])) }}" class="group inline-flex items-center justify-center gap-1.5 transition mx-auto"
                                    :class="accentColor && '{{ request('sort') }}' == 'status' ? accentClasses[accentColor].text : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'">
                                    <span>Status</span>
                                    @if(request('sort') == 'status')
                                        @if(request('direction') == 'asc')
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                            </svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-3.5 h-3.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        @endif
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 group-hover:text-slate-600 dark:group-hover:text-slate-300 transition">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 15 3.75 3.75L15.75 15m-7.5-6 3.75-3.75L15.75 9" />
                                        </svg>
                                    @endif
                                </a>
                            </th>

                            <th class="px-5 py-3.5 text-xs font-bold text-slate-500 dark:text-slate-400 tracking-wider text-center w-28 sm:w-36">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        {{-- Employee Rows Loop --}}
                        @forelse($employees as $item)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                                <td class="px-5 py-3.5 text-xs text-slate-500 dark:text-slate-400 font-medium text-center">
                                    {{ $employees->firstItem() + $loop->index }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="text-xs sm:text-sm font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $item->name }}
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-center text-xs text-slate-600 dark:text-slate-400">
                                    {{ $item->email }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-400 px-2.5 py-1 rounded-lg text-xs font-semibold">
                                        {{ $item->roles->first()?->name ?? 'Karyawan' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if($item->status === 'active')
                                        <span class="inline-flex items-center bg-green-100 dark:bg-green-950/40 text-green-700 dark:text-green-400 px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wide uppercase">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 px-2.5 py-1 rounded-lg text-[10px] sm:text-[11px] font-bold tracking-wide uppercase">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-center gap-3 sm:gap-2.5">
                                        {{-- 1-Click Password Reset + WhatsApp Message Action (Privileged Roles Only) --}}
                                        @if(in_array(session('role'), ['Kepala Sekolah', 'Owner', 'Yayasan', 'Admin', 'Super Admin']))
                                            <form action="{{ route('kepsek.users.reset-password', $item->id) }}" method="POST" class="inline"
                                                  onsubmit="return confirm('Reset sandi {{ addslashes($item->name) }} dan siapkan pesan WhatsApp?')">
                                                @csrf
                                                <button type="submit"
                                                    class="p-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 hover:bg-amber-100 transition"
                                                    title="1-Klik Reset Sandi + Kirim WA">
                                                    <i class="fa-solid fa-key text-xs"></i>
                                                </button>
                                            </form>
                                        @endif

                                        {{-- Edit Employee Action Link --}}
                                        <a href="{{ route('users.edit-employee', $item->id) }}"
                                            class="group p-1 text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors"
                                            title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                stroke-width="2" stroke="currentColor"
                                                class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                            </svg>
                                        </a>

                                        {{-- Delete Employee Form Action --}}
                                        <form action="{{ route('users.destroy-employee', $item->id) }}" method="POST"
                                            class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                onclick="return confirm('Yakin ingin menghapus data karyawan ini?')"
                                                class="group p-1 text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                                title="Hapus">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                                    stroke-width="2" stroke="currentColor"
                                                    class="w-4 h-4 sm:w-4.5 sm:h-4.5 transition group-hover:scale-110">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            {{-- Empty State Row --}}
                            <tr>
                                <td colspan="6" class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                                    Belum ada data karyawan & staf.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Table Footer: Record Count Summary & Pagination Links --}}
        <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
            <div class="text-center sm:text-left">
                Menampilkan
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $employees->firstItem() ?? 0 }}</span>
                -
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $employees->lastItem() ?? 0 }}</span>
                dari
                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $employees->total() ?? 0 }}</span>
                data
            </div>
            <div class="w-full sm:w-auto flex justify-center sm:justify-end dark:text-slate-300">
                {{ $employees->links() }}
            </div>
        </div>

        {{-- Modal: 1-Click Quick Add Core Staff (Auto-generates a strong password & prepares a WhatsApp message) --}}
        <div x-show="quickStaffModal" x-cloak x-transition.opacity
             class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div @click.outside="quickStaffModal = false"
                 class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tambah Staf Inti Cepat (1-Klik)</h3>
                        <p class="text-xs text-slate-500">Sandi kuat dibuat otomatis &amp; langsung siap kirim via WhatsApp.</p>
                    </div>
                    <button type="button" @click="quickStaffModal = false" class="p-1.5 text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form action="{{ route('kepsek.staff.quick-create') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required placeholder="Contoh: Ibu Siti Rahma"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Email Login *</label>
                        <input type="email" name="email" required placeholder="staf@sekolah.sch.id"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">No. WhatsApp</label>
                            <input type="text" name="phone" placeholder="0812..."
                                class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">Jabatan / Peran *</label>
                            <select name="role_name" required class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 font-bold">
                                <option value="Admin">Admin TU</option>
                                <option value="Akademik">Staf Akademik</option>
                                <option value="Pustakawan">Pustakawan</option>
                                <option value="Petugas Arsip">Petugas Arsip</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="quickStaffModal = false" class="px-4 py-2 rounded-xl text-slate-500 font-bold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white font-extrabold shadow transition hover:-translate-y-0.5 active:translate-y-0" :class="accentClasses[accentColor].solidBtn">Buat &amp; Siapkan WA</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

@endsection