{{--
    Course Assignments Index Page
    Purpose: Lists all e-learning assignments for a specific course, alongside a course summary banner.
    Key variables:
      - $course (Course model): Active course with related subject (name, code), classroom (name), and teacher->user (name).
      - $assignments (Collection or LengthAwarePaginator): List of Assignment models (id, title, description, due_date).
      - accentColor, accentClasses (Alpine.js globals from layouts.app): Dynamic theme styling.
    Main user actions:
      - Create a new assignment (route('assignments.create', $course->id)).
      - View and grade student submissions (route('assignments.submissions', [$course->id, $item->id])).
      - Edit or delete an existing assignment.
      - Paginate through assignments when multiple pages exist.
--}}
@extends('layouts.app')

@section('content')

    {{-- Main Page Container --}}
    <div class="p-4 sm:p-6 lg:p-8 transition-colors duration-300">

        {{-- Top Header: Page Title & Breadcrumb Navigation --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
            <div class="flex items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">Tugas & Evaluasi
                </h1>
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
                <a href="{{ route('courses.index') }}" class="hover:text-slate-800 dark:hover:text-slate-200 transition">
                    E-learning
                </a>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                    stroke="currentColor" class="w-3 h-3 text-slate-400 dark:text-slate-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
                <span class="font-semibold text-slate-800 dark:text-slate-200">
                    Tugas
                </span>
            </div>
        </div>


        {{-- Course Summary Banner Card --}}
        <div class="bg-gradient-to-r rounded-2xl p-6 text-white mb-6 shadow-sm"
            :class="accentClasses[accentColor].from + ' ' + accentClasses[accentColor].to">
            <h2 class="text-lg sm:text-xl font-bold mb-1">{{ $course->subject->name ?? '-' }}
                ({{ $course->subject->code ?? '-' }})</h2>
            <p class="text-xs sm:text-sm opacity-90 mb-4 font-medium">Kelas: {{ $course->classroom->name ?? '-' }}</p>
            <div class="flex items-center gap-2">
                {{-- Teacher Avatar Initial --}}
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-white/20 text-xs font-bold">
                    {{ substr($course->teacher->user->name ?? 'G', 0, 1) }}
                </span>
                <span class="text-xs font-semibold">Guru: {{ $course->teacher->user->name ?? '-' }}</span>
            </div>
        </div>

        {{-- Assignments List Card Container --}}
        <div
            class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm overflow-hidden transition-colors duration-300">

            {{-- Card Header: Section Title & Create Assignment Button --}}
            <div
                class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 p-5 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100 leading-none">
                        Daftar Tugas E-learning
                    </h2>
                    <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                        Buat tugas baru dan pantau pengumpulan nilai para siswa.
                    </p>
                </div>

                {{-- Create New Assignment Action Button --}}
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('assignments.create', $course->id) }}"
                        class="flex items-center justify-center gap-2 px-4 h-10 rounded-xl text-sm font-semibold text-white transition-all duration-200 shadow-md hover:shadow-lg hover:-translate-y-0.5 active:scale-95"
                        :class="accentClasses[accentColor].bg">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5" />
                        </svg>
                        <span>Buat Tugas Baru</span>
                    </a>
                </div>
            </div>

            {{-- Assignments List --}}
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($assignments as $item)
                    <div
                        class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4 hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition duration-150">
                        {{-- Assignment Info & Metadata --}}
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center transition-colors duration-200"
                                :class="accentClasses[accentColor].activeBg + ' ' + accentClasses[accentColor].text">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.03 0 1.9.693 2.166 1.638m-7.377 2.24c-.068.21-.113.43-.131.656a.75.75 0 0 1-.75.688H5.25a2.25 2.25 0 0 0-2.25 2.25v10.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-.899m-11.9-10.584c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 7.5 2.25H9c1.03 0 1.9.693 2.166 1.638" />
                                </svg>
                            </div>
                            <div class="space-y-1">
                                <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $item->title }}
                                </h3>
                                @if($item->description)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                                        {{ $item->description }}
                                    </p>
                                @endif
                                <div class="flex items-center gap-3 text-[10px] text-slate-400 dark:text-slate-500">
                                    <span
                                        class="inline-flex items-center gap-1 bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400 px-2 py-0.5 rounded font-medium">
                                        Tenggat: {{ $item->due_date->format('d M Y H:i') }}
                                    </span>
                                    <span>Telah diumumkan</span>
                                </div>
                            </div>
                        </div>

                        {{-- Item Action Buttons: Submissions/Grading, Edit & Delete --}}
                        <div class="flex items-center gap-2.5 self-end sm:self-start">
                            <a href="{{ route('assignments.submissions', [$course->id, $item->id]) }}"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700/80 text-slate-700 dark:text-slate-200 text-xs font-semibold rounded-lg transition duration-200"
                                title="Lihat Pengumpulan">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2"
                                    stroke="currentColor" class="w-3.5 h-3.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                                </svg>
                                <span>Nilai & Pengumpulan</span>
                            </a>
                            <a href="{{ route('assignments.edit', [$course->id, $item->id]) }}"
                                class="p-1.5 text-slate-400 transition-colors" :class="accentClasses[accentColor].hoverText"
                                title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                                    stroke="currentColor" class="w-4 h-4">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                </svg>
                            </a>
                            {{-- Delete Assignment Form with Confirmation Prompt --}}
                            <form action="{{ route('assignments.destroy', [$course->id, $item->id]) }}" method="POST"
                                class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" onclick="return confirm('Yakin ingin menghapus tugas ini?')"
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
                @empty
                    {{-- Empty Assignments State --}}
                    <div class="text-center py-12 text-slate-400 dark:text-slate-500 text-sm">
                        Belum ada tugas pelajaran untuk kelas ini.
                    </div>
                @endforelse
            </div>
        </div>

    </div>


    {{-- Pagination Links (Rendered only when $assignments is paginated) --}}
    @if(isset($assignments) && method_exists($assignments, 'hasPages') && $assignments->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 rounded-2xl mt-4">
            {{ $assignments->links() }}
        </div>
    @endif

@endsection