<?php

namespace App\Jobs;

use App\Models\ExportTask;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Queued job that generates a universal tabular PDF export for any supported Eloquent model.
 *
 * Queries school-scoped records, automatically discovers displayable table columns,
 * renders the `exports.universal_pdf` Blade view with DomPDF, saves the file to
 * local storage, and updates the associated `ExportTask` record.
 */
class GenerateUniversalPdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 2;

    /**
     * Maximum number of unhandled exceptions to allow before failing.
     *
     * @var int
     */
    public $maxExceptions = 1;

    /**
     * Maximum number of seconds the job may run before timing out.
     *
     * @var int
     */
    public $timeout = 300;

    /**
     * Tracking record for this export job.
     *
     * @var \App\Models\ExportTask
     */
    protected $exportTask;

    /**
     * School ID used to scope exported records.
     *
     * @var int|string|null
     */
    protected $schoolId;

    /**
     * Display name of the school shown on the PDF header.
     *
     * @var string|null
     */
    protected $schoolName;

    /**
     * Fully-qualified Eloquent model class name to export.
     *
     * @var string
     */
    protected $modelClass;

    /**
     * Short model name used in the output filename.
     *
     * @var string
     */
    protected $modelParam;

    /**
     * Create a new PDF export job instance.
     *
     * @param  \App\Models\ExportTask  $exportTask  Export task tracking record.
     * @param  int|string|null         $schoolId    Active school tenant ID.
     * @param  string|null             $schoolName  School display name for the document header.
     * @param  string                  $modelClass  Fully-qualified Eloquent model class name.
     * @param  string                  $modelParam  Short model name used when naming the PDF file.
     */
    public function __construct(ExportTask $exportTask, $schoolId, $schoolName, $modelClass, $modelParam)
    {
        $this->exportTask = $exportTask;
        $this->schoolId = $schoolId;
        $this->schoolName = $schoolName;
        $this->modelClass = $modelClass;
        $this->modelParam = $modelParam;
    }

    /**
     * Execute the PDF generation job and persist the resulting file and status.
     *
     * @return void
     *
     * @throws \Throwable Re-throws any exception after logging and marking the task as failed.
     */
    public function handle(): void
    {
        // Mark the task as actively processing so polling clients see progress.
        $this->exportTask->update(['status' => 'processing']);

        try {
            // Instantiate the target model to inspect its underlying database table name.
            $modelClass = $this->modelClass;
            $model = new $modelClass();
            $tableName = $model->getTable();

            // Query all rows, applying school_id tenant filtering whenever the table has a school_id column.
            $query = $modelClass::query();
            if ($this->schoolId && Schema::hasColumn($tableName, 'school_id')) {
                $query->where('school_id', $this->schoolId);
            }
            $data = $query->get();

            // Inspect table columns and strip internal, sensitive, or foreign-key (`*_id`) fields.
            $columns = Schema::getColumnListing($tableName);
            $excludeColumns = ['id', 'school_id', 'created_at', 'updated_at', 'deleted_at', 'password', 'remember_token', 'uuid', 'tenant_id'];

            $headers = collect($columns)->reject(function ($col) use ($excludeColumns) {
                return in_array($col, $excludeColumns) || str_ends_with($col, '_id');
            })->values()->toArray();

            // Fall back to the model's fillable attributes if no table columns remained.
            if (empty($headers)) {
                $headers = collect($model->getFillable())->reject(function ($col) use ($excludeColumns) {
                    return in_array($col, $excludeColumns) || str_ends_with($col, '_id');
                })->values()->toArray();
            }

            // Build the report title and fetch the School model for logo/letterhead metadata.
            $title = "Berkas Rekapitulasi Data " . preg_replace('/(?<!^)([A-Z])/', ' $1', class_basename($modelClass));
            $school = ($this->schoolId ? \App\Core\Models\School::find($this->schoolId) : null) ?? \App\Core\Models\School::first();

            // Render the universal PDF Blade template into binary PDF bytes via DomPDF.
            $pdf = Pdf::loadView('exports.universal_pdf', [
                'title' => $title,
                'headers' => $headers,
                'data' => $data,
                'school_name' => $this->schoolName ?: ($school->name ?? 'PiySchool Community'),
                'school' => $school
            ]);

            // Save the generated PDF to local storage under a unique task-prefixed path.
            $fileName = 'Export_' . date('Ymd_His') . '_' . $this->modelParam . '.pdf';
            $relativePath = 'exports/' . $this->exportTask->uuid . '_' . $fileName;

            Storage::disk('local')->put($relativePath, $pdf->output());

            // Mark the export task as completed and record the output filename and path.
            $this->exportTask->update([
                'title' => $title,
                'file_name' => $fileName,
                'file_path' => $relativePath,
                'status' => 'completed',
            ]);
        } catch (Throwable $e) {
            // Log full stack trace for debugging, store the error on the task, and rethrow for queue handling.
            Log::error("Export Job Failed [{$this->exportTask->uuid} : " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            $this->exportTask->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Handle a permanent job failure after retries or timeouts are exhausted.
     *
     * @param  \Throwable|null  $exception  Exception that caused the final failure, if available.
     * @return void
     */
    public function failed(?Throwable $exception): void
    {
        $this->exportTask->update([
            'status' => 'failed',
            'error_message' => $exception ? $exception->getMessage() : 'Gagal memproses ekspor berkas.',
        ]);
    }
}
