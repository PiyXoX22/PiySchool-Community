<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateUniversalPdfJob;
use App\Models\ExportTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles universal asynchronous PDF data exports for authorized school models.
 *
 * Allows staff roles to request PDF summaries of core or module models, tracks
 * background export task progress via UUID, and serves the generated PDF file
 * securely within the user's school tenant boundary.
 */
class UniversalPdfController extends Controller
{
    /**
     * Candidate model namespaces searched when resolving a short model name
     * (e.g., "Student" -> "App\Modules\Academic\Models\Student").
     *
     * @var array<int, string>
     */
    protected $namespaceMap = [
        'App\\Core\\Models\\',
        'App\\Modules\\Academic\\Models\\',
        'App\\Modules\\Library\\Models\\',
        'App\\Modules\\Arsip\\Models\\',
    ];

    /**
     * Ensure the current user belongs to the same school as the requested export task.
     *
     * @param  \App\Models\ExportTask  $task  The export task record being accessed.
     * @return void
     */
    protected function authorizeTaskAccess(ExportTask $task): void
    {
        $userSchoolId = session('school_id') ?? auth()->user()?->school_id;
        if (!$task->school_id || !$userSchoolId || (int) $task->school_id !== (int) $userSchoolId) {
            abort(403, 'Akses berkas ekspor ditolak. Berkas ini bukan milik sekolah Anda.');
        }
    }

    /**
     * Initiate a universal PDF export task for a given model name.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming request containing the `model` parameter.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse Task metadata JSON for AJAX or redirect to status view.
     */
    public function export(Request $request)
    {
        // Authorize only staff/management roles to export system data.
        $role = session('role');
        $allowedRoles = ['Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru', 'Pustakawan', 'Petugas Arsip'];
        if (!in_array($role, $allowedRoles, true) && !(auth()->check() && auth()->user()->roles()->whereIn('name', $allowedRoles)->exists())) {
            abort(403, 'Anda tidak memiliki wewenang untuk melakukan ekspor data sistem.');
        }

        // Read the target model class basename from request input or query string.
        $modelParam = $request->get('model') ?? $request->query('model');
        if (!$modelParam) {
            abort(400, 'Parameter model wajib diisi.');
        }

        // Block sensitive authentication and tenant models from generic export.
        $forbiddenModels = [
            'User', 'Role', 'Permission', 'School', 'Session',
        ];
        if (in_array($modelParam, $forbiddenModels, true)) {
            abort(403, 'Model data ini bersifat sensitif dan tidak dapat diekspor secara bebas.');
        }

        // Locate the fully-qualified model class across the allowed module namespaces.
        $modelClass = null;
        foreach ($this->namespaceMap as $ns) {
            $testClass = $ns . $modelParam;
            if (class_exists($testClass)) {
                $modelClass = $testClass;
                break;
            }
        }

        if (!$modelClass) {
            abort(404, 'Class model tidak ditemukan dalam jangkauan ekspor universal.');
        }

        // Format a human-readable document title by inserting spaces before capital letters.
        $title = 'Berkas Rekapitulasi Data ' . preg_replace('/(?<!^)([A-Z])/', ' $1', $modelParam);
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $schoolName = session('school_name')
            ?? ($schoolId ? \App\Core\Models\School::find($schoolId)?->name : null)
            ?? 'PiySchool Community';

        // Create a persistent ExportTask record to track progress and store the output file path.
        $task = ExportTask::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => auth()->id(),
            'school_id' => $schoolId,
            'type' => 'pdf_universal',
            'model_name' => $modelParam,
            'title' => $title,
            'status' => 'pending',
        ]);

        // Run synchronously if queue driver is 'sync', otherwise run right after sending the HTTP response.
        if (config('queue.default') === 'sync') {
            GenerateUniversalPdfJob::dispatchSync(
                $task,
                $schoolId,
                $schoolName,
                $modelClass,
                $modelParam
            );
        } else {
            GenerateUniversalPdfJob::dispatchAfterResponse(
                $task,
                $schoolId,
                $schoolName,
                $modelClass,
                $modelParam
            );
        }

        // Reload the task so synchronous runs immediately reflect updated status and file_name.
        $task->refresh();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'task_uuid' => $task->uuid,
                'title' => $task->title,
                'model_name' => $task->model_name,
                'status' => $task->status,
                'file_name' => $task->file_name,
                'download_url' => $task->isCompleted() ? route('export.download', $task->uuid) : null,
                'status_url' => route('export.status.check', $task->uuid),
                'view_url' => route('export.status.view', $task->uuid),
            ]);
        }

        return redirect()->route('export.status.view', $task->uuid);
    }

    /**
     * Render the HTML status page where a user can monitor an export task and download the PDF.
     *
     * @param  string  $uuid  Unique identifier of the ExportTask.
     * @return \Illuminate\View\View Rendered export status view.
     */
    public function statusView($uuid)
    {
        $task = ExportTask::where('uuid', $uuid)->firstOrFail();
        $this->authorizeTaskAccess($task);

        return view('exports.status', compact('task'));
    }

    /**
     * Return the current processing status of an export task as JSON for frontend polling.
     *
     * @param  string  $uuid  Unique identifier of the ExportTask.
     * @return \Illuminate\Http\JsonResponse JSON payload containing status, download URL, or error message.
     */
    public function statusCheck($uuid)
    {
        $task = ExportTask::where('uuid', $uuid)->firstOrFail();
        $this->authorizeTaskAccess($task);

        return response()->json([
            'uuid' => $task->uuid,
            'status' => $task->status,
            'title' => $task->title,
            'file_name' => $task->file_name,
            'download_url' => $task->isCompleted() ? route('export.download', $task->uuid) : null,
            'error' => $task->error_message,
        ]);
    }

    /**
     * Stream/download the completed PDF export file for the given task UUID.
     *
     * @param  string  $uuid  Unique identifier of the ExportTask.
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Symfony\Component\HttpFoundation\StreamedResponse File download response.
     */
    public function download($uuid)
    {
        $task = ExportTask::where('uuid', $uuid)->firstOrFail();
        $this->authorizeTaskAccess($task);

        // Verify the export finished successfully and has an associated file path.
        if (!$task->isCompleted() || !$task->file_path) {
            abort(404, 'Berkas ekspor belum selesai diproses atau sudah kedaluwarsa.');
        }

        // Check Laravel's configured 'local' storage disk first.
        if (Storage::disk('local')->exists($task->file_path)) {
            return Storage::disk('local')->download($task->file_path, $task->file_name ?? 'export_piyschool.pdf');
        }

        // Fallback checks across standard storage/app paths and direct absolute paths.
        $appPath = storage_path('app/' . $task->file_path);
        if (file_exists($appPath)) {
            return response()->download($appPath, $task->file_name ?? 'export_piyschool.pdf');
        }

        $privatePath = storage_path('app/private/' . $task->file_path);
        if (file_exists($privatePath)) {
            return response()->download($privatePath, $task->file_name ?? 'export_piyschool.pdf');
        }

        if (file_exists($task->file_path)) {
            return response()->download($task->file_path, $task->file_name ?? 'export_piyschool.pdf');
        }

        abort(404, 'Berkas ekspor belum selesai diproses atau sudah kedaluwarsa.');
    }
}
