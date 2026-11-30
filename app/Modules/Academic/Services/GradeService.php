<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\Grade;
use App\Modules\Academic\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service class responsible for managing student academic grades.
 *
 * Handles fetching grade registries for a classroom/subject/term and saving
 * knowledge/skill scores along with automatic final score and letter predicate calculation.
 */
class GradeService
{
    /**
     * Retrieve students in a classroom alongside their existing grades for a subject and term.
     *
     * @param int|string $classroomId The classroom ID to fetch students from.
     * @param int|string $subjectId The subject ID for the gradebook.
     * @param int|string $academicYearId The academic year ID.
     * @param int|string $semesterId The semester ID.
     * @return array{students: \Illuminate\Database\Eloquent\Collection, grades: \Illuminate\Database\Eloquent\Collection}
     */
    public function getGradesForRegistry($classroomId, $subjectId, $academicYearId, $semesterId)
    {
        // Fetch all students enrolled in the given classroom with their user details
        $students = Student::with('user')
            ->where('classroom_id', $classroomId)
            ->get();

        // Fetch existing grades for these students in the specified subject, year, and semester,
        // keyed by student_id for easy lookup when rendering the grade entry table
        $grades = Grade::where('subject_id', $subjectId)
            ->where('academic_year_id', $academicYearId)
            ->where('semester_id', $semesterId)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        return [
            'students' => $students,
            'grades' => $grades,
        ];
    }

    /**
     * Save, update, or clear student grades for a subject and academic term inside a transaction.
     *
     * Automatically calculates the average final score from knowledge and skill scores,
     * assigns a letter grade predicate (A-E), and deletes records when both scores are empty.
     *
     * @param array<int|string, array<string, mixed>> $gradesData Map of student IDs to score arrays ('score_knowledge', 'score_skill', 'notes').
     * @param int|string $subjectId The subject ID being graded.
     * @param int|string $academicYearId The academic year ID.
     * @param int|string $semesterId The semester ID.
     * @return bool Returns true once all valid grade entries have been processed.
     */
    public function saveGrades(array $gradesData, $subjectId, $academicYearId, $semesterId)
    {
        return DB::transaction(function () use ($gradesData, $subjectId, $academicYearId, $semesterId) {
            // Resolve the current school context and verify submitted student IDs belong to this school
            $schoolId = session('school_id') ?? auth()->user()?->school_id;
            $validStudentIds = Student::whereIn('id', array_keys($gradesData))
                ->when($schoolId, function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId);
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($gradesData as $studentId => $values) {
                // Skip any student ID that is invalid or outside the current school (tenant isolation)
                if (!in_array((int) $studentId, $validStudentIds, true)) {
                    continue;
                }

                // Parse scores as floats, treating empty strings or missing keys as null
                $scoreKnowledge = isset($values['score_knowledge']) && $values['score_knowledge'] !== '' ? (float) $values['score_knowledge'] : null;
                $scoreSkill = isset($values['score_skill']) && $values['score_skill'] !== '' ? (float) $values['score_skill'] : null;
                $notes = $values['notes'] ?? null;

                // If both knowledge and skill scores were cleared, remove any existing grade record
                if ($scoreKnowledge === null && $scoreSkill === null) {
                    Grade::where('student_id', $studentId)
                        ->where('subject_id', $subjectId)
                        ->where('academic_year_id', $academicYearId)
                        ->where('semester_id', $semesterId)
                        ->delete();
                    continue;
                }

                // Calculate the final score as the average of whichever score components are present
                $k = $scoreKnowledge ?? 0;
                $s = $scoreSkill ?? 0;
                $count = 0;
                if ($scoreKnowledge !== null) {
                    $count++;
                }
                if ($scoreSkill !== null) {
                    $count++;
                }
                $finalScore = $count > 0 ? ($k + $s) / $count : 0;

                // Determine the letter predicate based on the calculated final score
                $predicate = 'E';
                if ($finalScore >= 90) {
                    $predicate = 'A';
                } elseif ($finalScore >= 80) {
                    $predicate = 'B';
                } elseif ($finalScore >= 70) {
                    $predicate = 'C';
                } elseif ($finalScore >= 60) {
                    $predicate = 'D';
                }

                // Upsert the grade record for this student, subject, academic year, and semester
                Grade::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'subject_id' => $subjectId,
                        'academic_year_id' => $academicYearId,
                        'semester_id' => $semesterId,
                    ],
                    [
                        'school_id' => $schoolId,
                        'uuid' => (string) Str::uuid(),
                        'score_knowledge' => $scoreKnowledge,
                        'score_skill' => $scoreSkill,
                        'final_score' => $finalScore,
                        'predicate' => $predicate,
                        'notes' => $notes,
                    ]
                );
            }

            return true;
        });
    }
}
