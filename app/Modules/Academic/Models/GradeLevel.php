<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing an educational grade level (e.g., Grade 1, Class X, Semester 1).
 *
 * Each grade level belongs to a specific school (tenant) and groups classrooms
 * across Indonesian education tiers from early childhood (PAUD/TK) up to
 * higher education (university/doctorate).
 */
class GradeLevel extends Model
{
    /** @var string The database table associated with this model. */
    protected $table = 'grade_levels';

    /** @var array<int, string> Mass-assignable attributes for grade level creation/updates. */
    protected $fillable = [
        'school_id',
        'level',
        'name',
    ];

    /**
     * Get all classrooms that belong to this grade level.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function classrooms()
    {
        return $this->hasMany(Classroom::class);
    }

    /**
     * Return the complete standard Indonesian grade level catalog (from PAUD to University).
     *
     * Each top-level key is a human-readable education tier label, and its value is a list
     * of grade specifications containing a short `level` code and descriptive `name`.
     *
     * @return array<string, array<int, array{level: string, name: string}>>
     */
    public static function standardCatalog(): array
    {
        return [
            'PAUD & TK' => [
                ['level' => 'PAUD', 'name' => 'PAUD / Kelompok Bermain'],
                ['level' => 'TK-A', 'name' => 'TK A'],
                ['level' => 'TK-B', 'name' => 'TK B'],
            ],
            'SD / MI' => [
                ['level' => '1', 'name' => 'Kelas 1 SD/MI'],
                ['level' => '2', 'name' => 'Kelas 2 SD/MI'],
                ['level' => '3', 'name' => 'Kelas 3 SD/MI'],
                ['level' => '4', 'name' => 'Kelas 4 SD/MI'],
                ['level' => '5', 'name' => 'Kelas 5 SD/MI'],
                ['level' => '6', 'name' => 'Kelas 6 SD/MI'],
            ],
            'SMP / MTs' => [
                ['level' => 'VII', 'name' => 'Kelas VII SMP/MTs'],
                ['level' => 'VIII', 'name' => 'Kelas VIII SMP/MTs'],
                ['level' => 'IX', 'name' => 'Kelas IX SMP/MTs'],
            ],
            'SMA / SMK / MA' => [
                ['level' => 'X', 'name' => 'Kelas X SMA/SMK/MA'],
                ['level' => 'XI', 'name' => 'Kelas XI SMA/SMK/MA'],
                ['level' => 'XII', 'name' => 'Kelas XII SMA/SMK/MA'],
                ['level' => 'XIII', 'name' => 'Kelas XIII SMK 4 Tahun'],
            ],
            'Perguruan Tinggi / Kuliah' => [
                ['level' => 'SMT-1', 'name' => 'Semester 1 (Tingkat 1)'],
                ['level' => 'SMT-2', 'name' => 'Semester 2 (Tingkat 1)'],
                ['level' => 'SMT-3', 'name' => 'Semester 3 (Tingkat 2)'],
                ['level' => 'SMT-4', 'name' => 'Semester 4 (Tingkat 2)'],
                ['level' => 'SMT-5', 'name' => 'Semester 5 (Tingkat 3)'],
                ['level' => 'SMT-6', 'name' => 'Semester 6 (Tingkat 3)'],
                ['level' => 'SMT-7', 'name' => 'Semester 7 (Tingkat 4)'],
                ['level' => 'SMT-8', 'name' => 'Semester 8 (Tingkat 4)'],
                ['level' => 'S2', 'name' => 'Pascasarjana (S2 / Magister)'],
                ['level' => 'S3', 'name' => 'Doktoral (S3 / Doktor)'],
            ],
        ];
    }

    /**
     * Idempotently ensure all standard Indonesian grade levels exist for the given school,
     * then return all grade levels grouped by education tier.
     *
     * Any custom grade levels created outside the standard catalog are appended under a
     * separate custom group so they remain accessible in dropdowns.
     *
     * @param int|null $schoolId The ID of the school to seed/query, or null to query within current scope.
     * @return array<string, array<int, self>>
     */
    public static function ensureStandardLevelsForSchool(?int $schoolId): array
    {
        // Seed missing standard grade levels for this school without duplicating existing ones.
        if ($schoolId) {
            foreach (self::standardCatalog() as $items) {
                foreach ($items as $spec) {
                    // Bypass the global school scope during seeding so lookups match exact school_id + level pairs.
                    self::withoutGlobalScope('school')->firstOrCreate(
                        ['school_id' => $schoolId, 'level' => $spec['level']],
                        ['name' => $spec['name']]
                    );
                }
            }
        }

        // Load all grade levels for the school (or current tenant scope) and index by level code for O(1) lookup.
        $all = self::when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->get()
            ->keyBy('level');

        $grouped = [];
        $usedIds = [];

        // Group standard catalog entries in their canonical display order.
        foreach (self::standardCatalog() as $groupLabel => $items) {
            $groupItems = [];
            foreach ($items as $spec) {
                if (isset($all[$spec['level']])) {
                    $model = $all[$spec['level']];
                    $groupItems[] = $model;
                    $usedIds[$model->id] = true;
                }
            }
            if (!empty($groupItems)) {
                $grouped[$groupLabel] = $groupItems;
            }
        }

        // Collect any school-specific custom grade levels that were not part of the standard catalog.
        $custom = $all->filter(fn ($m) => !isset($usedIds[$m->id]))->values()->all();
        if (!empty($custom)) {
            $grouped['Tingkat Kustom Lainnya'] = $custom;
        }

        return $grouped;
    }

    /**
     * Bootstrap the model and register the multi-tenant global school scope.
     *
     * Automatically restricts queries to the active user's school unless the user
     * is a Super Admin or no authenticated session is active (e.g., CLI/seeders).
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no web session is logged in (e.g., artisan commands or seeders).
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Non-Super Admin users may only access records belonging to their assigned school.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows if a non-admin user has no resolved school_id.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }
}
