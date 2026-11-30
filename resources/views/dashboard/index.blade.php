{{--
    Template: Main Dashboard Entry View (dashboard/index.blade.php)
    Purpose: Serves as the central dashboard container that renders the role readiness checklist and dispatches to the active user's role-specific dashboard partial.
    Key Variables:
      - $role: Authenticated user's normalized role name (e.g., 'Kepala Sekolah', 'Admin', 'Akademik', 'Guru', 'Siswa', 'Parent', 'Pustakawan', 'Petugas Arsip').
      - $roleChecklist: Optional checklist configuration array passed to <x-dashboard.role-checklist>.
    Main User Actions:
      - Follow role onboarding checklist steps or trigger quick actions.
      - View KPIs, schedules, logs, and shortcuts tailored to the user's school role.
--}}
@extends('layouts.app')

@section('content')

    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-[1600px] mx-auto transition-colors duration-300">

        {{-- Role Readiness Checklist & 1-Click Quick Actions (Rendered for All Community Roles Except Principal) --}}
        @if(($role ?? null) !== 'Kepala Sekolah' && !empty($roleChecklist))
            <x-dashboard.role-checklist :checklist="$roleChecklist" />
        @endif

        {{-- Role-Based Dashboard View Dispatcher (8 Community Roles + Default Fallback) --}}
        @if($role === 'Kepala Sekolah')
            @include('dashboard.roles.kepsek')

        @elseif($role === 'Admin')
            @include('dashboard.roles.admin')

        @elseif(in_array($role, ['Akademik', 'Staf Akademik']))
            @include('dashboard.roles.akademik')

        @elseif($role === 'Guru' || $role === 'Teacher')
            @include('dashboard.roles.guru')

        @elseif($role === 'Siswa' || $role === 'Student')
            @include('dashboard.roles.siswa')

        @elseif($role === 'Parent')
            @include('dashboard.roles.parent')

        @elseif($role === 'Pustakawan')
            @include('dashboard.roles.pustakawan')

        @elseif($role === 'Petugas Arsip')
            @include('dashboard.roles.arsip')

        @else
            @include('dashboard.roles.default')
        @endif

    </div>

@endsection
