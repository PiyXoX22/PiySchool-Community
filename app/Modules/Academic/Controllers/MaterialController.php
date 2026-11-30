<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Services\MaterialService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing learning materials (Materi Pembelajaran) within an e-learning course.
 *
 * Allows teachers and admins to upload, edit, and remove course materials (text and files
 * such as documents, images, or videos up to 100MB). Students can view materials for courses
 * belonging to their assigned classroom.
 */
class MaterialController extends Controller implements HasMiddleware
{
    /**
     * Service layer instance for storing, updating, and deleting course materials.
     *
     * @var MaterialService
     */
    protected MaterialService $materialService;

    /**
     * Register controller middleware restricting upload/edit/delete actions to Teachers and Admins.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            (new Middleware(function ($request, $next) {
                // Verify that the user has permission to author or modify learning materials.
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Teacher', 'Guru'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengunggahan materi pembelajaran hanya untuk Guru.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy']),
        ];
    }

    /**
     * Inject the MaterialService dependency.
     *
     * @param MaterialService $materialService
     */
    public function __construct(MaterialService $materialService)
    {
        $this->materialService = $materialService;
    }

    /**
     * Display all learning materials for a specific course.
     *
     * @param int|string $courseId
     * @return \Illuminate\View\View
     */
    public function index($courseId)
    {
        // Load course with subject and classroom context.
        $course = Course::with(['subject', 'classroom'])->findOrFail($courseId);

        // Enforce classroom enrollment check when a student accesses the course materials.
        if (in_array(session('role'), ['Student', 'Siswa'])) {
            $student = \App\Modules\Academic\Models\Student::where('user_id', auth()->id() ?? session('user_id'))->first();
            if (!$student || $student->classroom_id !== $course->classroom_id) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar di kelas untuk materi ini.');
            }
        }

        // Retrieve all materials belonging to this course.
        $materials = $this->materialService->getMaterialsByCourse($courseId);

        return view('academic::materials.index', compact('course', 'materials'));
    }

    /**
     * Show the form for adding a new learning material to a course.
     *
     * @param int|string $courseId
     * @return \Illuminate\View\View
     */
    public function create($courseId)
    {
        $course = Course::findOrFail($courseId);
        return view('academic::materials.create', compact('course'));
    }

    /**
     * Validate and store a new learning material with an optional file attachment.
     *
     * @param Request $request
     * @param int|string $courseId
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);

        // Ensure teachers can only upload materials to courses they teach.
        if (in_array(session('role'), ['Teacher', 'Guru'])) {
            $teacher = \App\Modules\Academic\Models\Teacher::where('user_id', auth()->id() ?? session('user_id'))->first();
            if (!$teacher || $course->teacher_id !== $teacher->id) {
                abort(403, 'Akses ditolak. Anda bukan guru pengampu untuk kelas ini.');
            }
        }

        // Validate title, optional rich text content, and allowed file MIME types (up to 100MB).
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,gif,webp,mp4,webm,ogg,mov,mkv,zip|max:102400'
        ], [
            'title.required' => 'Judul materi wajib diisi.',
            'file.max' => 'Ukuran berkas maksimal adalah 100MB.',
            'file.mimes' => 'Format file yang didukung: Video (MP4, WebM, MKV), Gambar (JPG, PNG, WebP), dan Dokumen (PDF, PPT, Word, Excel, ZIP).'
        ]);

        // Prepare payload and attach the uploaded file object if provided.
        $data = $request->except(['file']);
        $data['course_id'] = $courseId;
        if ($request->hasFile('file')) {
            $data['file'] = $request->file('file');
        }

        // Persist the material and handle file upload through the service layer.
        $this->materialService->create($data);

        return redirect()->route('materials.index', $courseId)->with('success', 'Materi pembelajaran berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing learning material.
     *
     * @param int|string $courseId
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($courseId, $id)
    {
        $course = Course::findOrFail($courseId);
        $material = $this->materialService->findById($id);

        // Verify the material exists and actually belongs to the requested course.
        if (!$material || $material->course_id != $courseId) {
            abort(404, 'Materi pembelajaran tidak ditemukan pada kelas ini.');
        }

        return view('academic::materials.edit', compact('course', 'material'));
    }

    /**
     * Validate and update an existing learning material.
     *
     * @param Request $request
     * @param int|string $courseId
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $courseId, $id)
    {
        // Validate updated fields and optional replacement attachment.
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,jpg,jpeg,png,gif,webp,mp4,webm,ogg,mov,mkv,zip|max:102400'
        ], [
            'title.required' => 'Judul materi wajib diisi.',
            'file.max' => 'Ukuran berkas maksimal adalah 100MB.',
            'file.mimes' => 'Format file yang didukung: Video (MP4, WebM, MKV), Gambar (JPG, PNG, WebP), dan Dokumen (PDF, PPT, Word, Excel, ZIP).'
        ]);

        // Extract scalar fields and pass any new uploaded file to the service layer.
        $data = $request->except(['file']);
        if ($request->hasFile('file')) {
            $data['file'] = $request->file('file');
        }

        $this->materialService->update($id, $data);

        return redirect()->route('materials.index', $courseId)->with('success', 'Materi pembelajaran berhasil diperbarui.');
    }

    /**
     * Delete a learning material from a course.
     *
     * @param int|string $courseId
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($courseId, $id)
    {
        // Confirm the material belongs to the given course before deleting it.
        $material = $this->materialService->findById($id);
        if (!$material || $material->course_id != $courseId) {
            abort(404, 'Materi pembelajaran tidak ditemukan pada kelas ini.');
        }
        $this->materialService->delete($id);
        return redirect()->route('materials.index', $courseId)->with('success', 'Materi pembelajaran berhasil dihapus.');
    }
}
