<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Teacher;
use App\Core\Models\User;
use App\Core\Models\Role;
use App\Services\Security\BlindIndexService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Service layer for managing Teacher records and their linked User accounts.
 *
 * Handles paginated listing with search/sorting, CRUD operations wrapped in
 * database transactions, safe deletion checks, and Excel/CSV bulk imports.
 */
class TeacherService
{
    /**
     * Retrieve a paginated list of teachers with optional search and sorting.
     *
     * @param string|null $search    Keyword to match NIP, phone, user name/email, or NIK blind index.
     * @param string      $sort      Column name to sort by (whitelisted).
     * @param string      $direction Sort direction ('asc' or 'desc').
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAllPaginated(?string $search = null, string $sort = 'nip', string $direction = 'asc')
    {
        // V-005 SECURITY PATCH: Enforce multi-tenant strict filtering through relation existence
        // Using whereHas('user') ensures User's global school scope is applied to Teacher queries.
        $query = Teacher::whereHas('user')->with('user');

        // Apply search filters if a search keyword was provided.
        if ($search) {
            $cleanSearch = trim($search);
            $query->where(function ($q) use ($cleanSearch) {
                // Match against Teacher's NIP, phone, or the linked User's name and email.
                $q->where('nip', 'like', "%{$cleanSearch}%")
                    ->orWhere('phone', 'like', "%{$cleanSearch}%")
                    ->orWhereHas('user', function ($userQuery) use ($cleanSearch) {
                        $userQuery->where('name', 'like', "%{$cleanSearch}%")
                            ->orWhere('email', 'like', "%{$cleanSearch}%");
                    });

                // Perform a blind-index exact match lookup when the search input looks like a 4-16 digit NIK.
                if (preg_match('/^[0-9]{4,16}$/', $cleanSearch)) {
                    $hashed = BlindIndexService::hash($cleanSearch);
                    $q->orWhere('nik_hash', $hashed);
                }
            });
        }

        // Validate the sort column and direction against a strict whitelist to prevent SQL injection.
        $allowedSort = ['nip', 'gender', 'phone', 'status'];
        $sort = in_array($sort, $allowedSort) ? $sort : 'nip';
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';

        // Return 10 teacher records per page.
        return $query->orderBy($sort, $direction)->paginate(10);
    }

    /**
     * Find a single teacher by primary key along with their linked User account.
     *
     * @param int|string $id Teacher primary key ID.
     * @return Teacher
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findById($id): Teacher
    {
        return Teacher::with('user')->findOrFail($id);
    }

    /**
     * Create a new User account, assign the Teacher role, and create the Teacher profile.
     *
     * @param array $data Validated teacher and account attributes.
     * @return Teacher
     */
    public function create(array $data): Teacher
    {
        // Wrap account creation, role assignment, and profile creation in a single transaction.
        return DB::transaction(function () use ($data) {
            // Super Admins may specify a target school_id; regular tenant users use their own school_id.
            $isSuperAdmin = auth()->user()?->hasRole('Super Admin') ?? (session('role') === 'Super Admin');
            $schoolId = $isSuperAdmin
                ? ($data['school_id'] ?? auth()->user()?->school_id ?? session('school_id'))
                : (auth()->user()?->school_id ?? session('school_id') ?? $data['school_id'] ?? null);

            // Create the login User account (including encrypted NIK if provided).
            $user = User::create([
                'uuid' => (string) Str::uuid(),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'nik' => $data['nik'] ?? null,
                // V-004 SECURITY PATCH: Disallow 'password123', fallback to random secure string
                'password' => Hash::make($data['password'] ?? \Illuminate\Support\Str::random(16)),
                'status' => 'active',
                'school_id' => $schoolId
            ]);

            // Look up the 'Teacher' role and attach it to the newly created user.
            $role = Role::where('name', 'Teacher')->first();
            if ($role) {
                $user->roles()->sync([$role->id]);
            }

            // Create the linked Teacher profile record (carrying encrypted NIK if provided).
            return Teacher::create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $user->id,
                'school_id' => $schoolId,
                'nik' => $data['nik'] ?? null,
                'nip' => $data['nip'] ?? null,
                'gender' => $data['gender'] ?? 'male',
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => $data['status'] ?? 'active'
            ]);
        });
    }

    /**
     * Update an existing teacher's profile and linked User account details.
     *
     * @param int|string $id   Teacher primary key ID.
     * @param array      $data Updated teacher and user attributes.
     * @return Teacher
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function update($id, array $data): Teacher
    {
        return DB::transaction(function () use ($id, $data) {
            // Load the teacher record and its associated user.
            $teacher = $this->findById($id);

            // Prepare updated attributes for the linked User account.
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? $teacher->user->phone,
            ];
            if (array_key_exists('nik', $data)) {
                $userData['nik'] = $data['nik'];
            }
            // Only re-hash and overwrite the password when a new password is supplied.
            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }
            $teacher->user->update($userData);

            // Prepare updated attributes for the Teacher profile table.
            $teacherUpdateData = [
                'nip' => $data['nip'] ?? null,
                'gender' => $data['gender'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => $data['status'] ?? 'active'
            ];

            if (array_key_exists('nik', $data)) {
                $teacherUpdateData['nik'] = $data['nik'];
            }

            $teacher->update($teacherUpdateData);

            return $teacher;
        });
    }

    /**
     * Safely delete a teacher profile and permanently remove the linked User account.
     *
     * Prevents deletion if the teacher is still assigned as a homeroom teacher,
     * course instructor, or has active teaching schedules.
     *
     * @param int|string $id Teacher primary key ID.
     * @return bool
     * @throws \Exception If the teacher is still referenced in Academic modules.
     */
    public function delete($id): bool
    {
        return DB::transaction(function () use ($id) {
            $teacher = $this->findById($id);
            $userId = $teacher->user_id;

            // V-005 SECURITY PATCH: Prevent deletion if teacher is linked to Academic modules
            $hasClassrooms = \App\Modules\Academic\Models\Classroom::where('teacher_id', $id)->exists();
            $hasCourses = \App\Modules\Academic\Models\Course::where('teacher_id', $id)->exists();
            $hasSchedules = \App\Modules\Academic\Models\Schedule::where('teacher_id', $id)->exists();

            if ($hasClassrooms || $hasCourses || $hasSchedules) {
                throw new \Exception('Akun Guru tidak dapat dihapus karena masih menjadi Wali Kelas, mengajar Mata Pelajaran, atau memiliki Jadwal aktif.');
            }

            // Delete the Teacher profile record first.
            $teacher->delete();

            // V-005 SECURITY PATCH: Permanently obliterate the user account to free up the email and erase orphaned DB rows
            $userToDelete = User::withTrashed()->find($userId);
            if ($userToDelete) {
                // Remove pivot roles before hard-deleting the user.
                $userToDelete->roles()->detach();
                // Execute hard delete so the email can be reused cleanly.
                $userToDelete->forceDelete();
            }

            return true;
        });
    }

    /**
     * Import teacher records from an uploaded Excel (.xlsx, .xls) or CSV (.csv, .txt) file.
     *
     * Automatically normalizes flexible school administration headers, genders,
     * and phone numbers, updating existing accounts by email or creating new ones.
     *
     * @param \Illuminate\Http\UploadedFile|null $file     Uploaded spreadsheet file.
     * @param int|string|null                    $schoolId Optional target school ID override.
     * @return array{imported: int, updated: int, skipped: int, errors: array<int, string>}
     * @throws \InvalidArgumentException When no file is provided or the extension is unsupported.
     * @throws \Exception                When the file contains no valid data rows.
     */
    public function importFromFile($file, $schoolId = null): array
    {
        // Resolve the target school ID from parameter, authenticated user, or session.
        $schoolId = $schoolId ?? auth()->user()?->school_id ?? session('school_id');

        if (!$file) {
            throw new \InvalidArgumentException('File spreadsheet belum dipilih.');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $realPath = $file->getRealPath();

        $rows = [];
        if (in_array($extension, ['xlsx', 'xls'])) {
            // Load Excel spreadsheet via PhpSpreadsheet and extract the active sheet as a 2D array.
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($realPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rawRows = $sheet->toArray(null, true, true, false);

            if (!empty($rawRows)) {
                // First row is treated as headers and mapped to canonical field names.
                $rawHeaders = array_shift($rawRows);
                $headers = array_map(function ($h) {
                    return \App\Services\Import\SmartSchoolImportService::mapHeaderToCanonical((string)$h);
                }, $rawHeaders);

                foreach ($rawRows as $row) {
                    // Skip completely empty rows in the spreadsheet.
                    $hasContent = false;
                    foreach ($row as $c) {
                        if (!is_null($c) && trim((string)$c) !== '') {
                            $hasContent = true;
                            break;
                        }
                    }
                    if (!$hasContent) continue;

                    // Combine mapped headers with row cell values into an associative array.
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
            // Parse CSV/TXT files line by line, stripping UTF-8 BOM if present.
            if (($handle = fopen($realPath, 'r')) !== false) {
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
                        // Skip blank CSV lines.
                        $hasContent = false;
                        foreach ($data as $c) {
                            if (!is_null($c) && trim((string)$c) !== '') {
                                $hasContent = true;
                                break;
                            }
                        }
                        if (!$hasContent) continue;

                        // Map each column value to its canonical header key.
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

        // Abort early if no usable data rows were parsed.
        if (empty($rows)) {
            throw new \Exception('File kosong atau tidak memiliki baris data yang valid.');
        }

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $errors = [];

        // Process each parsed teacher row individually.
        foreach ($rows as $idx => $row) {
            // Spreadsheet row number (1-indexed plus 1 header row).
            $rowNumber = $idx + 2;
            $name = trim((string)($row['name'] ?? $row['nama_lengkap'] ?? $row['nama'] ?? ''));
            $email = trim((string)($row['email'] ?? ''));
            $nip = !empty($row['nip']) ? trim((string)$row['nip']) : null;

            // Teacher name is mandatory; record an error and skip if missing.
            if (empty($name)) {
                $skippedCount++;
                $errors[] = "Baris {$rowNumber}: Kolom nama guru wajib diisi.";
                continue;
            }

            // Generate a deterministic fallback email address if none was provided in the sheet.
            if (empty($email)) {
                $cleanSlug = Str::slug($name, '');
                $nipSuffix = $nip ? preg_replace('/[^0-9]/', '', $nip) : rand(1000, 9999);
                $email = strtolower("{$cleanSlug}.{$nipSuffix}@guru.sch.id");
            }

            // Normalize gender, phone, digits-only NIK, and address values.
            $gender = \App\Services\Import\SmartSchoolImportService::normalizeGender($row['gender'] ?? $row['jenis_kelamin'] ?? null);
            $phone = \App\Services\Import\SmartSchoolImportService::normalizePhone($row['phone'] ?? $row['no_hp'] ?? null);
            $nik = !empty($row['nik']) ? preg_replace('/[^0-9]/', '', (string)$row['nik']) : null;
            $address = !empty($row['address'] ?? $row['alamat'] ?? null) ? trim((string)($row['address'] ?? $row['alamat'])) : null;

            // Upsert the User and Teacher records atomically inside a transaction.
            DB::transaction(function () use ($name, $email, $nip, $gender, $phone, $nik, $address, $schoolId, &$importedCount, &$updatedCount) {
                // Check whether a User account with this email already exists.
                $user = User::where('email', $email)->first();
                if ($user) {
                    $user->update([
                        'name' => $name,
                        'phone' => $phone ?? $user->phone,
                        'nik' => $nik ?? $user->nik,
                    ]);
                    $teacher = Teacher::where('user_id', $user->id)->first();
                    if ($teacher) {
                        // Update the existing Teacher profile and finish this row early.
                        $teacher->update([
                            'nip' => $nip ?? $teacher->nip,
                            'gender' => $gender,
                            'phone' => $phone ?? $teacher->phone,
                            'address' => $address ?? $teacher->address,
                        ]);
                        $updatedCount++;
                        return;
                    }
                } else {
                    // Create a brand new User account with a secure random password.
                    $user = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'nik' => $nik,
                        'password' => Hash::make(Str::random(16)),
                        'status' => 'active',
                        'school_id' => $schoolId,
                    ]);
                    $role = Role::where('name', 'Teacher')->first();
                    if ($role) {
                        $user->roles()->sync([$role->id]);
                    }
                }

                // Create the new Teacher profile linked to the User.
                Teacher::create([
                    'uuid' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'school_id' => $schoolId,
                    'nik' => $nik,
                    'nip' => $nip,
                    'gender' => $gender,
                    'phone' => $phone,
                    'address' => $address,
                    'status' => 'active',
                ]);
                $importedCount++;
            });
        }

        return [
            'imported' => $importedCount,
            'updated' => $updatedCount,
            'skipped' => $skippedCount,
            'errors' => $errors,
        ];
    }
}
