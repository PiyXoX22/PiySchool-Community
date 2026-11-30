<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Requests\TeacherRequest;
use App\Modules\Academic\Services\TeacherService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Class TeacherController
 *
 * Manages teacher master data in the Academic module, including listing, CRUD operations,
 * downloading official Excel import templates, and importing teacher records in bulk.
 * Enforces separate read and write role permissions via controller middleware.
 */
class TeacherController extends Controller implements HasMiddleware
{
    /**
     * Service layer handling teacher queries, persistence, and spreadsheet imports.
     *
     * @var TeacherService
     */
    protected TeacherService $teacherService;

    /**
     * Define route middleware for read and write access control.
     *
     * Read access is granted to school staff and teachers, while write/import operations
     * are restricted to school admins, principals, and administration staff.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            // Read access for viewing teacher directory data.
            new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Akademik', 'Tata Usaha', 'Teacher', 'Guru', 'Owner', 'Yayasan'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak.');
                }
                return $next($request);
            }),
            // Write/mutation access for creating, editing, deleting, importing, and downloading templates.
            (new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Super Admin', 'Kepala Sekolah', 'Admin', 'Tata Usaha', 'Owner', 'Yayasan'];
                $hasRole = in_array($role, $allowed) || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());
                if (!$hasRole) {
                    abort(403, 'Akses ditolak. Pengelolaan data guru hanya untuk Admin dan Kepala Sekolah.');
                }
                return $next($request);
            }))->only(['create', 'store', 'edit', 'update', 'destroy', 'import', 'downloadTemplate']),
        ];
    }

    /**
     * Inject the TeacherService dependency.
     *
     * @param TeacherService $teacherService Service handling teacher business logic.
     */
    public function __construct(TeacherService $teacherService)
    {
        $this->teacherService = $teacherService;
    }

    /**
     * Display a paginated, searchable, and sortable list of teachers.
     *
     * @param Request $request Incoming HTTP request with optional search, sort, and direction query params.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Retrieve paginated teachers sorted by NIP ascending by default.
        $teachers = $this->teacherService->getAllPaginated(
            $request->get('search'),
            $request->get('sort', 'nip'),
            $request->get('direction', 'asc')
        );

        return view('academic::teachers.index', compact('teachers'));
    }

    /**
     * Show the form for creating a new teacher record.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('academic::teachers.create');
    }

    /**
     * Validate and store a newly created teacher record.
     *
     * @param TeacherRequest $request Validated request containing teacher details.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(TeacherRequest $request)
    {
        // Persist the new teacher record via the service layer.
        $this->teacherService->create($request->validated());
        return redirect()->route('teachers.index')->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Show the form for editing an existing teacher record.
     *
     * @param int|string $id Primary key or identifier of the teacher record.
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Locate the teacher record to populate the edit form.
        $teacher = $this->teacherService->findById($id);
        return view('academic::teachers.edit', compact('teacher'));
    }

    /**
     * Validate and update an existing teacher record.
     *
     * @param TeacherRequest $request Validated request containing updated teacher fields.
     * @param int|string $id Primary key or identifier of the teacher to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(TeacherRequest $request, $id)
    {
        // Save the updated teacher attributes through the service layer.
        $this->teacherService->update($id, $request->validated());
        return redirect()->route('teachers.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Delete a teacher record, catching and reporting any constraint or business errors.
     *
     * @param int|string $id Primary key or identifier of the teacher to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        try {
            // Attempt deletion via the service layer.
            $this->teacherService->delete($id);
            return redirect()->route('teachers.index')->with('success', 'Data guru berhasil dihapus.');
        } catch (\Exception $e) {
            // Redirect back with the exception message if deletion fails (e.g., active relations).
            return redirect()->route('teachers.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Download the official Excel (.xlsx) template for bulk teacher import.
     *
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadTemplate()
    {
        // Build the pre-formatted teacher spreadsheet template and stream it as an .xlsx download.
        $spreadsheet = \App\Services\Import\SmartSchoolImportService::createTeacherSpreadsheet();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Guru_ERP.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Import_Guru_ERP.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Import teacher records from an uploaded Excel or CSV file (with typo-tolerant header matching).
     *
     * @param Request $request Incoming HTTP request containing the uploaded spreadsheet 'file'.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function import(Request $request)
    {
        // Validate the uploaded file format and maximum size (10 MB).
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);

        try {
            // Resolve the active school context and run the bulk import service.
            $schoolId = session('school_id') ?? auth()->user()?->school_id;
            $res = $this->teacherService->importFromFile($request->file('file'), $schoolId);

            // Build a human-readable summary of imported, updated, and skipped rows.
            $msg = "Import data guru selesai! Ditambahkan: {$res['imported']} guru baru, Diperbarui: {$res['updated']} guru.";
            if ($res['skipped'] > 0) {
                $msg .= " Dilewati: {$res['skipped']} baris.";
            }

            return redirect()->route('teachers.index')->with('success', $msg);
        } catch (\Throwable $e) {
            // Report any import failure back to the teacher index page.
            return redirect()->route('teachers.index')->with('error', 'Gagal mengimpor data guru: ' . $e->getMessage());
        }
    }
}
