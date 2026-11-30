<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Student;
use App\Modules\Academic\Models\Classroom;
use App\Core\Models\User;
use App\Core\Models\Role;
use App\Services\Security\BlindIndexService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Service class responsible for managing student accounts, profiles, and bulk spreadsheet imports.
 *
 * Coordinates synchronized creation, updates, and soft-deletion of both User and Student
 * records, supports blind-index searches on encrypted national IDs (NIK/No KK), and imports
 * student data from Excel (.xlsx, .xls) and CSV files.
 */
class StudentService
{
    /**
     * Retrieve a paginated list of students with optional search and sorting.
     *
     * Supports searching by NIS, NISN, user name/email, and exact 4-16 digit NIK/No KK
     * lookups via BlindIndexService without decrypting the entire table.
     *
     * @param string|null $search Optional search keyword or numeric ID.
     * @param string $sort Column name to sort by (whitelist-validated: 'nis', 'nisn', 'gender', 'status').
     * @param string $direction Sort order direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator Paginated collection of Student models.
     */
    public function getAllPaginated(?string $search = null, string $sort = 'nis', string $direction = 'asc')
    {
        // Eager load user account and classroom relations to avoid N+1 queries
        $query = Student::with(['user', 'classroom']);

        if ($search) {
            $cleanSearch = trim($search);
            $query->where(function ($q) use ($cleanSearch) {
                $q->where('nis', 'like', "%{$cleanSearch}%")
                    ->orWhere('nisn', 'like', "%{$cleanSearch}%")
                    ->orWhereHas('user', function ($userQuery) use ($cleanSearch) {
                        $userQuery->where('name', 'like', "%{$cleanSearch}%")
                            ->orWhere('email', 'like', "%{$cleanSearch}%");
                    });

                // Blind Index search for NIK / KK without performing full-table decryption
                if (preg_match('/^[0-9]{4,16}$/', $cleanSearch)) {
                    $hashed = BlindIndexService::hash($cleanSearch);
                    $q->orWhere('nik_hash', $hashed)
                      ->orWhere('no_kk_hash', $hashed);
                }
            });
        }

        // Whitelist sort column and normalize direction
        $allowedSort = ['nis', 'nisn', 'gender', 'status'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'nis';
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 students per page
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Find a student record by ID with user and classroom relations loaded.
     *
     * @param int|string $id The primary key ID of the student.
     * @return \App\Modules\Academic\Models\Student The matched student model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the student is not found.
     */
    public function findById($id): Student
    {
        return Student::with(['user', 'classroom'])->findOrFail($id);
    }

    /**
     * Create a new student profile along with its linked User account and Student role.
     *
     * Executes inside a database transaction so both User and Student records succeed or fail together.
     *
     * @param array<string, mixed> $data Validated student and user attributes.
     * @return \App\Modules\Academic\Models\Student The newly created student model.
     */
    public function create(array $data): Student
    {
        // Resolve the target school ID from the authenticated user, session, or explicit payload
        $schoolId = auth()->user()?->school_id ?? session('school_id') ?? $data['school_id'] ?? null;

        return DB::transaction(function () use ($data, $schoolId) {
            // Create user account (including encrypted NIK if provided)
            $user = User::create([
                'uuid' => (string) Str::uuid(),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'nik' => $data['nik'] ?? null,
                // V-004 SECURITY PATCH: Never use predictable static passwords or NIS
                'password' => Hash::make($data['password'] ?? Str::random(16)),
                'status' => 'active',
                'school_id' => $schoolId ?? auth()->user()?->school_id
            ]);

            // Assign the 'Student' role to the newly created user
            $role = Role::where('name', 'Student')->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }

            // Create the Student profile with encrypted NIK and Family Card number (No KK)
            return Student::create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user->id,
                'classroom_id' => $data['classroom_id'] ?? null,
                'school_id' => $schoolId ?? auth()->user()?->school_id,
                'nik' => $data['nik'] ?? null,
                'no_kk' => $data['no_kk'] ?? null,
                'nisn' => $data['nisn'] ?? null,
                'nis' => $data['nis'] ?? null,
                'gender' => $data['gender'] ?? 'male',
                'birth_place' => $data['birth_place'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'status' => $data['status'] ?? 'active'
            ]);
        });
    }

    /**
     * Update an existing student profile and its associated User account inside a transaction.
     *
     * @param int|string $id The primary key ID of the student to update.
     * @param array<string, mixed> $data Validated student and user attributes to update.
     * @return \App\Modules\Academic\Models\Student The updated student model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the student is not found.
     */
    public function update($id, array $data): Student
    {
        return DB::transaction(function () use ($id, $data) {
            $student = $this->findById($id);

            // Prepare and update linked user account details
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? $student->user->phone,
            ];
            if (array_key_exists('nik', $data)) {
                $userData['nik'] = $data['nik'];
            }
            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }
            $student->user->update($userData);

            // Prepare and update student-specific profile fields
            $studentUpdateData = [
                'classroom_id' => $data['classroom_id'] ?? null,
                'nisn' => $data['nisn'] ?? null,
                'nis' => $data['nis'] ?? null,
                'gender' => $data['gender'],
                'birth_place' => $data['birth_place'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'status' => $data['status'] ?? 'active'
            ];

            if (array_key_exists('nik', $data)) {
                $studentUpdateData['nik'] = $data['nik'];
            }
            if (array_key_exists('no_kk', $data)) {
                $studentUpdateData['no_kk'] = $data['no_kk'];
            }

            $student->update($studentUpdateData);

            return $student;
        });
    }

    /**
     * Delete a student profile and soft-delete its linked User account inside a transaction.
     *
     * @param int|string $id The primary key ID of the student to delete.
     * @return bool Returns true after both records are deleted.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException When the student is not found.
     */
    public function delete($id): bool
    {
        return DB::transaction(function () use ($id) {
            $student = $this->findById($id);
            $userId = $student->user_id;

            $student->delete();

            // Soft-delete the linked user account
            User::destroy($userId);

            return true;
        });
    }

    /**
     * Process bulk student import from an Excel (.xlsx, .xls) or CSV spreadsheet file.
     *
     * Parses header columns flexibly, matches classrooms, normalizes gender and birth dates,
     * and either updates existing students (matched by NIS or email) or creates new ones.
     *
     * @param \Illuminate\Http\UploadedFile|null $file The uploaded spreadsheet or CSV file.
     * @param int|string|null $schoolId Optional school ID override; defaults to current user/session school.
     * @return array{total: int, imported: int, updated: int, skipped: int, errors: array<int, string>} Import summary metrics and row-level errors.
     *
     * @throws \InvalidArgumentException When no file is provided or the file extension is unsupported.
     * @throws \Exception When the file is empty or contains no valid data rows.
     */
    public function importFromFile($file, $schoolId = null): array
    {
        $schoolId = $schoolId ?? auth()->user()?->school_id ?? session('school_id');

        if (!$file) {
            throw new \InvalidArgumentException('File spreadsheet belum dipilih.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $realPath = $file->getRealPath();

        // 1. Extract data rows from the uploaded spreadsheet or CSV file
        $rows = [];
        if (in_array($extension, ['xlsx', 'xls'])) {
            $spreadsheet = IOFactory::load($realPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rawRows = $sheet->toArray(null, true, true, false);

            if (!empty($rawRows)) {
                // Map the first row's headers into canonical field names
                $rawHeaders = array_shift($rawRows);
                $headers = array_map(function ($h) {
                    return \App\Services\Import\SmartSchoolImportService::mapHeaderToCanonical((string)$h);
                }, $rawHeaders);

                foreach ($rawRows as $row) {
                    // Skip completely blank rows
                    $hasContent = false;
                    foreach ($row as $c) {
                        if (!is_null($c) && trim((string)$c) !== '') {
                            $hasContent = true;
                            break;
                        }
                    }
                    if (!$hasContent) {
                        continue;
                    }

                    // Combine canonical headers with row cell values into an associative array
                    $rowAssoc = [];
                    foreach ($headers as $index => $header) {
                        if (!empty($header)) {
                            $rowAssoc[$header] = $row[$index] ?? null;
                        }
                    }
                    $rows[] = $rowAssoc;
                }
            }
        } elseif (in_array($extension, ['csv', 'txt'])) {
            if (($handle = fopen($realPath, 'r')) !== false) {
                // Skip UTF-8 BOM (Byte Order Mark) if present at the start of the CSV
                $bom = fread($handle, 3);
                if ($bom !== "\xEF\xBB\xBF") {
                    rewind($handle);
                }
                $rawHeaders = fgetcsv($handle, 2000, ',');
                if ($rawHeaders) {
                    $headers = array_map(function ($h) {
                        return \App\Services\Import\SmartSchoolImportService::mapHeaderToCanonical((string)$h);
                    }, $rawHeaders);

                    while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                        // Skip empty CSV rows
                        $hasContent = false;
                        foreach ($data as $c) {
                            if (!is_null($c) && trim((string)$c) !== '') {
                                $hasContent = true;
                                break;
                            }
                        }
                        if (!$hasContent) {
                            continue;
                        }

                        // Map columns to canonical header keys
                        $rowAssoc = [];
                        foreach ($headers as $index => $header) {
                            if (!empty($header)) {
                                $rowAssoc[$header] = $data[$index] ?? null;
                            }
                        }
                        $rows[] = $rowAssoc;
                    }
                }
                fclose($handle);
            }
        } else {
            throw new \InvalidArgumentException('Format file tidak didukung. Harap gunakan format .xlsx, .xls, atau .csv');
        }

        if (empty($rows)) {
            throw new \Exception('File kosong atau tidak memiliki baris data yang valid.');
        }

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $errors = [];

        // Preload all classrooms belonging to this school, keyed by lowercase name for fast matching
        $classrooms = Classroom::where('school_id', $schoolId)->get()->keyBy(function ($c) {
            return strtolower(trim($c->name));
        });

        // 2. Process each extracted row into student updates or creations
        foreach ($rows as $idx => $row) {
            $rowNumber = $idx + 2;
            $name = trim((string)($row['name'] ?? $row['nama_lengkap'] ?? $row['nama'] ?? ''));
            $email = trim((string)($row['email'] ?? ''));

            // Skip rows missing the required student name
            if (empty($name)) {
                $skippedCount++;
                $errors[] = "Baris {$rowNumber}: Kolom nama wajib diisi.";
                continue;
            }

            // Generate a unique fallback student email if none was provided
            if (empty($email)) {
                $cleanSlug = Str::slug($name, '');
                $nisSuffix = !empty($row['nis']) ? preg_replace('/[^0-9]/', '', (string)$row['nis']) : rand(1000, 9999);
                $email = strtolower("{$cleanSlug}.{$nisSuffix}@student.sch.id");
            }

            // Normalize gender values (tolerant of typos and Indonesian variants like L/P/Laki-laki/Perempuan)
            $gender = \App\Services\Import\SmartSchoolImportService::normalizeGender($row['gender'] ?? $row['jenis_kelamin'] ?? null);

            // Match classroom input to a school classroom ID (exact match first, then partial fallback)
            $classroomId = null;
            $classInput = trim((string)($row['classroom'] ?? $row['kelas'] ?? $row['rombel'] ?? ''));
            if (!empty($classInput)) {
                $lowerClass = strtolower($classInput);
                if (isset($classrooms[$lowerClass])) {
                    $classroomId = $classrooms[$lowerClass]->id;
                } else {
                    $matched = $classrooms->first(function ($c) use ($lowerClass) {
                        return str_contains(strtolower($c->name), $lowerClass) || str_contains($lowerClass, strtolower($c->name));
                    });
                    $classroomId = $matched?->id;
                }
            }

            // Normalize birth date (supports Excel serial numbers, DD/MM/YYYY, and Indonesian month names)
            $birthDate = \App\Services\Import\SmartSchoolImportService::normalizeDate($row['birth_date'] ?? $row['tanggal_lahir'] ?? null);

            // Sanitize identifier fields and strip non-numeric characters from NIK and No KK
            $nis = !empty($row['nis']) ? trim((string)$row['nis']) : null;
            $nisn = !empty($row['nisn']) ? trim((string)$row['nisn']) : null;
            $birthPlace = !empty($row['birth_place'] ?? $row['tempat_lahir'] ?? null) ? trim((string)($row['birth_place'] ?? $row['tempat_lahir'])) : null;
            $nik = !empty($row['nik']) ? preg_replace('/[^0-9]/', '', (string)$row['nik']) : null;
            $noKk = !empty($row['kk'] ?? $row['no_kk'] ?? null) ? preg_replace('/[^0-9]/', '', (string)($row['kk'] ?? $row['no_kk'])) : null;

            // Check if the student is already registered in this school (matched by NIS or email)
            $existingStudent = Student::where('school_id', $schoolId)
                ->where(function ($q) use ($email, $nis) {
                    if ($nis) {
                        $q->where('nis', $nis);
                    }
                    if ($email) {
                        $q->orWhereHas('user', function ($uq) use ($email) {
                            $uq->where('email', $email);
                        });
                    }
                })
                ->first();

            try {
                if ($existingStudent) {
                    // Update existing student profile fields, keeping existing values when import cells are empty
                    $existingStudent->update([
                        'classroom_id' => $classroomId ?? $existingStudent->classroom_id,
                        'nis' => $nis ?? $existingStudent->nis,
                        'nisn' => $nisn ?? $existingStudent->nisn,
                        'gender' => $gender,
                        'birth_place' => $birthPlace ?? $existingStudent->birth_place,
                        'birth_date' => $birthDate ?? $existingStudent->birth_date,
                        'nik' => $nik ?? $existingStudent->nik,
                        'no_kk' => $noKk ?? $existingStudent->no_kk,
                    ]);

                    if ($existingStudent->user) {
                        $existingStudent->user->update([
                            'name' => $name,
                            'nik' => $nik ?? $existingStudent->user->nik,
                        ]);
                    }

                    $updatedCount++;
                } else {
                    // Create a brand new student and linked user account with a secure random password
                    $this->create([
                        'school_id' => $schoolId,
                        'name' => $name,
                        'email' => $email,
                        'password' => Str::random(16),
                        'classroom_id' => $classroomId,
                        'nis' => $nis,
                        'nisn' => $nisn,
                        'gender' => $gender,
                        'birth_place' => $birthPlace,
                        'birth_date' => $birthDate,
                        'nik' => $nik,
                        'no_kk' => $noKk,
                        'status' => 'active',
                    ]);

                    $importedCount++;
                }
            } catch (\Throwable $e) {
                // Record per-row errors and continue importing remaining rows
                $skippedCount++;
                $errors[] = "Baris {$rowNumber} ({$name}): " . $e->getMessage();
            }
        }

        return [
            'total' => count($rows),
            'imported' => $importedCount,
            'updated' => $updatedCount,
            'skipped' => $skippedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Backward-compatible wrapper for importing students from an Excel file.
     *
     * @param \Illuminate\Http\UploadedFile|null $file The uploaded spreadsheet file.
     * @return array{total: int, imported: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFromExcel($file)
    {
        return $this->importFromFile($file);
    }
}