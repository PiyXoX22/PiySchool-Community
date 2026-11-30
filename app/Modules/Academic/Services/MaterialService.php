<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Material;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing course learning materials and file uploads.
 *
 * Handles fetching materials per course, validating uploaded file extensions safely,
 * and storing/updating/deleting associated attachment files on disk.
 */
class MaterialService
{
    /**
     * Retrieve all learning materials for a given course, newest first.
     *
     * @param int|string $courseId The ID of the course to fetch materials for.
     * @return \Illuminate\Database\Eloquent\Collection Collection of Material models.
     */
    public function getMaterialsByCourse($courseId)
    {
        return Material::where('course_id', $courseId)->orderBy('created_at', 'desc')->get();
    }

    /**
     * Whitelist of safe file extensions allowed for uploaded learning materials.
     *
     * @var array<int, string>
     */
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx',
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'mp4', 'webm', 'ogg', 'mov', 'mkv', 'zip',
    ];

    /**
     * Determine a safe file extension for an uploaded file against the allowed whitelist.
     *
     * Falls back to guessing from MIME type or 'bin' if the client extension is not whitelisted,
     * preventing dangerous executable uploads (e.g., .php, .exe).
     *
     * @param \Illuminate\Http\UploadedFile $file The uploaded file instance.
     * @return string A sanitized, safe file extension.
     */
    private function resolveSafeExtension($file): string
    {
        // Check the client-provided extension first; if disallowed, try MIME guessing or default to 'bin'
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            $guessed = strtolower((string) $file->guessExtension());
            $ext = in_array($guessed, self::ALLOWED_EXTENSIONS, true) ? $guessed : 'bin';
        }
        return $ext;
    }

    /**
     * Create a new learning material record and upload its attached file if provided.
     *
     * @param array<string, mixed> $data Validated material attributes, optionally containing an UploadedFile at 'file'.
     * @return \App\Modules\Academic\Models\Material The newly created material model.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Generate UUID and attach current school context
            $data['uuid'] = (string) Str::uuid();
            $data['school_id'] = $data['school_id'] ?? session('school_id') ?? auth()->user()?->school_id;

            // Process and move the uploaded file to public/uploads/materials if present and valid
            if (isset($data['file']) && $data['file']->isValid()) {
                $file = $data['file'];
                $ext = $this->resolveSafeExtension($file);
                $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $ext;
                $file->move(public_path('uploads/materials'), $filename);
                $data['file_path'] = 'uploads/materials/' . $filename;
            }
            // Remove the UploadedFile object before mass-assigning attributes to the model
            unset($data['file']);

            return Material::create($data);
        });
    }

    /**
     * Find a learning material by its ID with its parent course relation loaded.
     *
     * @param int|string $id The primary key ID of the material.
     * @return \App\Modules\Academic\Models\Material The matched material model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the material is not found.
     */
    public function findById($id)
    {
        return Material::with('course')->findOrFail($id);
    }

    /**
     * Update an existing learning material and replace its uploaded file if a new one is provided.
     *
     * @param int|string $id The primary key ID of the material to update.
     * @param array<string, mixed> $data Validated attributes to update, optionally containing a new 'file'.
     * @return \App\Modules\Academic\Models\Material The updated material model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the material is not found.
     */
    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $material = Material::findOrFail($id);

            if (isset($data['file']) && $data['file']->isValid()) {
                // Delete the previous attachment file from disk if it exists
                if ($material->file_path && file_exists(public_path($material->file_path))) {
                    @unlink(public_path($material->file_path));
                }

                // Sanitize extension, store the new file, and update the stored file_path
                $file = $data['file'];
                $ext = $this->resolveSafeExtension($file);
                $filename = time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $ext;
                $file->move(public_path('uploads/materials'), $filename);
                $data['file_path'] = 'uploads/materials/' . $filename;
            }

            $material->update($data);
            return $material;
        });
    }

    /**
     * Delete a learning material record and its attached file from disk inside a transaction.
     *
     * @param int|string $id The primary key ID of the material to delete.
     * @return bool Returns true after deletion completes.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the material is not found.
     */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $material = Material::findOrFail($id);

            // Clean up the physical file on disk before removing the database record
            if ($material->file_path && file_exists(public_path($material->file_path))) {
                @unlink(public_path($material->file_path));
            }

            $material->delete();
            return true;
        });
    }
}
