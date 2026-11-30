<?php

namespace App\Http\Controllers\Public;

use App\Core\Models\School;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renders the public landing page for PiySchool Community Edition.
 *
 * Fetches basic school profile information and high-level public statistics
 * (student, teacher, classroom, and library book counts) while degrading
 * gracefully if database migrations have not yet been executed.
 */
class LandingController extends Controller
{
    /**
     * Display the PiySchool Community Edition homepage (Single-School Open Source).
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        // Initialize default empty school metadata and zeroed statistics.
        $school = null;
        $stats = [
            'students' => 0,
            'teachers' => 0,
            'classrooms' => 0,
            'books' => 0,
        ];

        try {
            // Load the first (single-school) record if the schools table exists.
            if (Schema::hasTable('schools')) {
                $school = School::first();
            }

            // Populate public summary counts for each installed module table.
            if ($school) {
                if (Schema::hasTable('students')) {
                    $stats['students'] = DB::table('students')->where('school_id', $school->id)->count();
                }
                if (Schema::hasTable('teachers')) {
                    $stats['teachers'] = DB::table('teachers')->where('school_id', $school->id)->count();
                }
                if (Schema::hasTable('classrooms')) {
                    $stats['classrooms'] = DB::table('classrooms')->where('school_id', $school->id)->whereNull('deleted_at')->count();
                }
                if (Schema::hasTable('library_books')) {
                    $stats['books'] = DB::table('library_books')->where('school_id', $school->id)->count();
                }
            }
        } catch (\Throwable $e) {
            // Keep the landing page safe to render even before the database is migrated.
        }

        return view('public.landing', compact('school', 'stats'));
    }
}
