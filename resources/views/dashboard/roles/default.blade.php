{{--
    Fallback Role Dashboard (PiySchool Community Edition)
    Purpose: Displayed when the authenticated user's role does not have a dedicated dashboard view.
    Key variables:
      - $role   (string|null): Display name of the user's current role.
      - $school (object|null): Current school context containing $school->name.
    Main user actions:
      - Navigate via the sidebar menu according to assigned permissions.
      - Open the account profile settings page via route('profile.edit').
--}}
<div class="space-y-6">
    {{-- Welcome & Role Summary Card --}}
    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
        {{-- Community Edition Badge --}}
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold mb-3"
            :class="accentClasses[accentColor].badge">
            PiySchool Community Edition
        </span>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">
            Selamat Datang, {{ auth()->user()?->name ?? session('nama') ?? 'Pengguna' }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
            Anda masuk sebagai <strong>{{ $role ?? 'Pengguna' }}</strong> di <strong>{{ $school->name ?? 'Sekolah' }}</strong>.
            Gunakan menu navigasi di sisi kiri untuk mengakses fitur sesuai hak akses Anda.
        </p>

        {{-- Profile Management Shortcut --}}
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('profile.edit') }}"
                class="px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm transition"
                :class="accentClasses[accentColor].bg">
                Kelola Profil Akun
            </a>
        </div>
    </div>
</div>
