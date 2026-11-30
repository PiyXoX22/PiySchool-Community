<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Requests\StudentRequest;
use App\Modules\Academic\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Class StudentController
 *
 * Manages student master data in the Academic module, including CRUD operations,
 * downloadable CSV/Excel import templates, and bulk student imports from spreadsheets.
 */
class StudentController extends Controller implements HasMiddleware
{
    /**
     * Service layer encapsulating student queries, persistence, and bulk import logic.
     *
     * @var StudentService
     */
    protected StudentService $studentService;

    /**
     * Define middleware for all actions in this controller.
     *
     * Access is restricted to school leadership, administrative staff, academic staff, and teachers.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                $role = session('role');
                $allowed = ['Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru'];
                // Verify authorization via active session role (strict comparison) or assigned DB roles.
                $hasRole = in_array($role, $allowed, true)
                    || ($request->user() && $request->user()->roles()->whereIn('name', $allowed)->exists());

                if (!$hasRole) {
                    abort(403, 'Akses ditolak.');
                }

                return $next($request);
            }),
        ];
    }

    /**
     * Inject the StudentService dependency.
     *
     * @param StudentService $studentService Service handling student operations.
     */
    public function __construct(StudentService $studentService)
    {
        $this->studentService = $studentService;
    }

    /**
     * Display a paginated, searchable, and sortable list of students.
     *
     * @param Request $request Incoming HTTP request with optional search, sort, and direction parameters.
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Fetch paginated students sorted by NIS ascending by default.
        $students = $this->studentService->getAllPaginated(
            $request->get('search'),
            $request->get('sort', 'nis'),
            $request->get('direction', 'asc')
        );

        return view('academic::students.index', compact('students'));
    }

    /**
     * Show the form for creating a new student record.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Load classrooms sorted alphabetically for the student's class assignment dropdown.
        $classrooms = Classroom::orderBy('name')->get();

        return view('academic::students.create', compact('classrooms'));
    }

    /**
     * Validate and store a newly created student record.
     *
     * @param StudentRequest $request Validated request containing student profile and account fields.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StudentRequest $request)
    {
        try {
            // Create the student (and linked user account) through the service layer.
            $this->studentService->create($request->validated());

            return redirect()->route('students.index')->with('success', 'Data siswa berhasil ditambahkan.');
        } catch (\Exception $e) {
            // Surface any domain or database error as a flash error message.
            return redirect()->route('students.index')->with('error', $e->getMessage());
        }
    }

    /**
     * Show the form for editing an existing student record.
     *
     * @param int|string $id Primary key or identifier of the student.
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Load the student record along with available classrooms for reassignment.
        $student = $this->studentService->findById($id);
        $classrooms = Classroom::orderBy('name')->get();

        return view('academic::students.edit', compact('student', 'classrooms'));
    }

    /**
     * Validate and update an existing student record.
     *
     * @param StudentRequest $request Validated request containing updated student data.
     * @param int|string $id Primary key or identifier of the student to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(StudentRequest $request, $id)
    {
        // Persist updated student attributes via the service layer.
        $this->studentService->update($id, $request->validated());

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Delete a student record.
     *
     * @param int|string $id Primary key or identifier of the student to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Remove the student via the service layer and redirect with confirmation.
        $this->studentService->delete($id);

        return redirect()->route('students.index')->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Stream a downloadable student import template in either CSV or Excel (.xlsx) format.
     *
     * @param Request $request Incoming HTTP request with optional 'format' query param ('xlsx' or 'csv').
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadTemplate(Request $request)
    {
        $format = strtolower($request->get('format', 'xlsx'));

        // Handle CSV template generation with UTF-8 BOM so Excel opens Indonesian characters cleanly.
        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="Template_Import_Siswa_PiySchool.csv"',
            ];

            $columns = ['nama_lengkap', 'email', 'nis', 'nisn', 'kelas', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nik', 'no_kk'];
            $examples = [
                ['Ahmad Rizky Pratama', 'ahmad.rizky@school.id', '20261001', '0081234567', 'X MIPA 1', 'L', 'Jakarta', '2008-05-14', '3201234567890001', '3201234567890002'],
                ['Siti Nurhaliza', 'siti.nurhaliza@school.id', '20261002', '0081234568', 'X MIPA 1', 'P', 'Bandung', '2008-08-20', '3201234567890003', '3201234567890004'],
            ];

            $callback = function () use ($columns, $examples) {
                $file = fopen('php://output', 'w');
                // Write UTF-8 Byte Order Mark (BOM) for proper spreadsheet encoding detection.
                fputs($file, "\xEF\xBB\xBF");
                fputcsv($file, $columns);
                foreach ($examples as $row) {
                    fputcsv($file, $row);
                }
                fclose($file);
            };

            return response()->streamDownload($callback, 'Template_Import_Siswa_PiySchool.csv', $headers);
        }

        // Default to generating a styled Excel (.xlsx) template via SmartSchoolImportService.
        $spreadsheet = \App\Services\Import\SmartSchoolImportService::createStudentSpreadsheet();
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'Template_Import_Siswa_PiySchool.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Template_Import_Siswa_PiySchool.xlsx"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Import student records in bulk from an uploaded Excel or CSV file.
     *
     * @param Request $request Incoming HTTP request containing the uploaded 'file' field.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function import(Request $request)
    {
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        // Validate file presence, allowed MIME types, and maximum size (5 MB).
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv,txt|max:5120',
        ]);

        // Double-check the file extension explicitly before passing it to the importer.
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'xls', 'csv', 'txt'], true)) {
            return back()->with('error', 'Format file tidak didukung! Harap unggah file berformat .xlsx, .xls, atau .csv');
        }

        try {
            // Execute the import and collect counts of newly added, updated, and skipped rows.
            $res = $this->studentService->importFromFile($file, $schoolId);

            $msg = "Import data siswa berhasil! Ditambahkan: {$res['imported']} siswa baru";
            if ($res['updated'] > 0) {
                $msg .= ", diperbarui: {$res['updated']} siswa";
            }
            if ($res['skipped'] > 0) {
                $msg .= ", dilewati: {$res['skipped']} baris";
            }

            // If partial row warnings occurred, show up to 4 details alongside the success summary.
            if (!empty($res['errors'])) {
                $detailErrors = implode(' | ', array_slice($res['errors'], 0, 4));
                if (count($res['errors']) > 4) {
                    $detailErrors .= ' | dan ' . (count($res['errors']) - 4) . ' peringatan lainnya.';
                }
                return redirect()->route('students.index')
                    ->with('success', $msg)
                    ->with('warning', $detailErrors);
            }

            return redirect()->route('students.index')->with('success', $msg);
        } catch (\Throwable $e) {
            // Catch any fatal parsing or database error and return to the previous page.
            return back()->with('error', 'Gagal mengimport data: ' . $e->getMessage());
        }
    }
}
