{{-- 
    View: app\Modules\Academic\Views\materials\index.blade.php
    Purpose: Listing page for materials in the Academic module (table, search, pagination and row actions).
    Layout: extends layouts.app and renders inside the @section('content') block.
    Note: this file only contains presentation logic; data comes from the matching controller in app/Modules/Academic/Controllers.
--}}
@extends('layouts.app')

{{-- Main content slot rendered inside layouts.app. --}}
@section('content')

    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Header Atas (Judul Utama & Breadcrumb) --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Materi
                    Pembelajaran</h1>
            </div>

            <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    Dashboard
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <a href="{{ route('courses.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    E-learning
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Materi
                </span>
            </div>
        </div>


        {{-- Info Kelas Card --}}
        <div class="bg-gradient-to-r rounded-2xl p-6 text-white mb-6 shadow-sm"
            :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
            <h2 class="text-lg sm:text-xl font-bold mb-1">{{ $course->subject->name ?? '-' }}
                ({{ $course->subject->code ?? '-' }})</h2>
            <p class="text-xs sm:text-sm opacity-90 mb-4">Kelas: {{ $course->classroom->name ?? '-' }}</p>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-white/20 text-xs font-bold">
                    {{ substr($course->teacher->user->name ?? 'G', 0, 1) }}
                </span>
                <span class="text-xs font-semibold">Guru: {{ $course->teacher->user->name ?? '-' }}</span>
            </div>
        </div>

        {{-- Card Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Card Header --}}
            <div
                class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100 leading-none">
                        Daftar Materi
                    </h2>
                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                        Unggah dan kelola bahan ajar untuk kelas ini.
                    </p>
                </div>

                {{-- Action Button --}}
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('materials.create', $course->id) }}"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                        </svg>
                        <span>Tambah Materi</span>
                    </a>
                </div>
            </div>

            {{-- List Materi --}}
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                {{-- Loop over the records; the @empty branch below handles the no-data case. --}}
                @forelse($materials as $item)
                    <div
                        class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                                :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $item->title }}
                                </h3>
                                @if($item->content)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                                        {{ strip_tags($item->content) }}
                                    </p>
                                @endif

                                @if($item->file_path)
                                    @php
                                        $ext = strtolower(pathinfo($item->file_path, PATHINFO_EXTENSION));
                                        $isVideo = in_array($ext, ['mp4', 'webm', 'ogg', 'mov', 'mkv']);
                                        $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                                    @endphp

                                    @if($isVideo)
                                        <div class="mt-2.5 max-w-lg rounded-xl overflow-hidden bg-black/90 border border-slate-200 dark:border-slate-700 shadow-sm">
                                            <video controls class="w-full max-h-72 object-contain bg-black">
                                                <source src="{{ asset($item->file_path) }}" type="video/{{ $ext === 'mov' ? 'mp4' : $ext }}">
                                                Browser Anda tidak mendukung pemutar video HTML5.
                                            </video>
                                        </div>
                                    @elseif($isImage)
                                        <div class="mt-2.5 max-w-sm rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-sm group">
                                            <a href="{{ asset($item->file_path) }}" target="_blank">
                                                <img src="{{ asset($item->file_path) }}" alt="{{ $item->title }}" class="w-full h-auto max-h-56 object-cover hover:scale-105 transition-transform duration-200">
                                            </a>
                                        </div>
                                    @endif
                                @endif
                                <div class="flex items-center gap-3 text-[10px] text-slate-400 dark:text-slate-500">
                                    <span>Diunggah pada {{ $item->created_at->format('d M Y H:i') }}</span>
                                    @if($item->file_path)
                                        <span class="w-1 h-1 rounded-full bg-slate-300 dark:bg-slate-700"></span>
                                        <a href="{{ asset($item->file_path) }}" target="_blank"
                                            class="hover:underline flex items-center gap-1 font-semibold"
                                            :class="accentClasses[accentColor].text">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                                stroke="currentColor" class="w-3 h-3">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            Unduh Lampiran
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 self-end sm:self-start">
                            <a href="{{ route('materials.edit', [$course->id, $item->id]) }}"
                                class="p-1.5 text-slate-400 transition-colors" :class="accentClasses[accentColor].hoverText"
                                title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                </svg>
                            </a>
                            {{-- Form: submits the entered data to the controller route in the action attribute. --}}
                            <form action="{{ route('materials.destroy', [$course->id, $item->id]) }}" method="POST"
                                class="inline">
                                {{-- CSRF token: protects this form against cross-site request forgery. --}}
                                @csrf
                                {{-- Method spoofing: browsers only send GET/POST, so PUT/PATCH/DELETE is simulated here. --}}
                                @method('DELETE')
                                <button type="submit" onclick="return confirm('Yakin ingin menghapus materi ini?')"
                                    class="p-1.5 text-slate-400 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                    title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                        stroke="currentColor" class="w-4 h-4">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                {{-- Empty state: shown when there are no records to display. --}}
                @empty
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                        Belum ada materi pembelajaran untuk kelas ini.
                    </div>
                @endforelse
            </div>
        </div>

    </div>


    {{-- Pagination (Wajib Ada) --}}
    @if(isset($materials) && method_exists($materials, 'hasPages') && $materials->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 rounded-2xl mt-4">
            {{-- Pagination links (keep the current search/sort query string). --}}
            {{ $materials->links() }}
        </div>
    @endif

@endsection