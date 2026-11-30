<?php

namespace Tests\Feature;

use App\Modules\Academic\Models\Student;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * End-to-end verification test suite for PiySchool Community Edition.
 *
 * Ensures that public guest pages load cleanly, legacy SaaS/Enterprise endpoints
 * remain disabled (HTTP 404), all 8 Community roles can log in and render their
 * permitted dashboards/modules, and report card PDF generation works for students and parents.
 */
class CommunityEditionVerificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Prepare a fresh migrated database seeded with Community Edition demo data before each test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * Verify that the public landing, login, and forgot-password pages render with HTTP 200.
     *
     * @return void
     */
    public function test_public_landing_and_login_pages_render_without_errors(): void
    {
        // Confirm the public landing page shows the Community Edition branding.
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('PiySchool Community');

        // Confirm the login screen renders cleanly.
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('PiySchool Community');

        // Confirm the password-reset request page is accessible to guests.
        $this->get('/forgot-password')->assertStatus(200);
    }

    /**
     * Verify that removed Enterprise/API routes return HTTP 404 in Community Edition.
     *
     * @return void
     */
    public function test_removed_enterprise_and_api_endpoints_return_404(): void
    {
        // Check legacy API, paywall, multi-tenant, and monitoring routes that must not exist.
        foreach (['/api/login', '/api/v1/login', '/paywall', '/admin/schools', '/owner/branches', '/pulse'] as $uri) {
            $this->get($uri)->assertStatus(404);
        }
    }

    /**
     * Verify that each seeded Community role can authenticate and open its dashboard and allowed pages.
     *
     * @param string        $email    Demo account email address.
     * @param string        $roleName Human-readable role name for diagnostic assertion messages.
     * @param array<string> $pages    List of relative URIs expected to return HTTP 200 for this role.
     * @return void
     */
    #[DataProvider('communityRolesProvider')]
    public function test_all_community_roles_can_login_and_render_dashboard_and_key_pages(
        string $email,
        string $roleName,
        array $pages
    ): void {
        // Submit the login form with the demo account credentials and expect redirect to dashboard.
        $loginResponse = $this->post(route('login.process'), [
            'username' => $email,
            'password' => 'password',
        ]);

        $loginResponse->assertRedirect(route('dashboard'));

        // Verify the role-specific dashboard renders without server or authorization errors.
        $dashboard = $this->get('/dashboard');
        $this->assertSame(
            200,
            $dashboard->getStatusCode(),
            "Expected HTTP 200 on /dashboard for role [{$roleName}], got {$dashboard->getStatusCode()}."
        );

        // Visit every permitted page for this role and assert HTTP 200.
        foreach ($pages as $path) {
            $resp = $this->get($path);
            $this->assertSame(
                200,
                $resp->getStatusCode(),
                "Expected HTTP 200 for role [{$roleName}] on [{$path}], got {$resp->getStatusCode()}."
            );
        }
    }

    /**
     * Provide demo credentials and expected accessible routes for all 8 Community roles.
     *
     * @return array<string, array{0: string, 1: string, 2: array<int, string>}>
     */
    public static function communityRolesProvider(): array
    {
        return [
            'Kepala Sekolah' => [
                'kepsek@nusantara.sch.id',
                'Kepala Sekolah',
                [
                    '/profile',
                    '/settings',
                    '/roles',
                    '/roles/create',
                    '/school/announcements',
                    '/kepsek/executive-report',
                    '/users/index-employee',
                    '/users/create-employee',
                    '/users/index-parent',
                    '/academic/academic-years',
                    '/academic/semesters',
                    '/academic/departments',
                    '/academic/classrooms',
                    '/academic/subjects',
                    '/academic/curriculums',
                    '/academic/schedules',
                    '/academic/courses',
                    '/academic/teachers',
                    '/academic/students',
                    '/academic/promotions',
                    '/academic/attendances',
                    '/academic/grades',
                    '/academic/grades/report-cards',
                    '/academic/staff-attendances',
                    '/academic/teacher-evaluations',
                    '/library/books',
                    '/library/categories',
                    '/library/borrowings',
                    '/arsip/documents',
                    '/arsip/categories',
                    '/arsip/incoming',
                    '/arsip/outgoing',
                ],
            ],
            'Admin' => [
                'admin@nusantara.sch.id',
                'Admin',
                [
                    '/profile',
                    '/settings',
                    '/school/announcements',
                    '/users/index-employee',
                    '/users/index-parent',
                    '/academic/students',
                    '/academic/teachers',
                    '/library/books',
                    '/arsip/documents',
                ],
            ],
            'Akademik' => [
                'akademik@nusantara.sch.id',
                'Akademik',
                [
                    '/profile',
                    '/academic/academic-years',
                    '/academic/semesters',
                    '/academic/departments',
                    '/academic/classrooms',
                    '/academic/subjects',
                    '/academic/curriculums',
                    '/academic/schedules',
                    '/academic/students',
                    '/academic/promotions',
                    '/academic/grades',
                    '/academic/grades/report-cards',
                ],
            ],
            'Teacher' => [
                'guru@nusantara.sch.id',
                'Teacher',
                [
                    '/profile',
                    '/academic/schedules',
                    '/academic/courses',
                    '/academic/attendances',
                    '/academic/grades',
                    '/academic/grades/report-cards',
                    '/academic/staff-attendances',
                    '/academic/teacher-evaluations',
                ],
            ],
            'Student' => [
                'siswa@nusantara.sch.id',
                'Student',
                [
                    '/profile',
                    '/academic/student-attendance',
                    '/academic/courses',
                    '/academic/grades/report-cards',
                ],
            ],
            'Parent' => [
                'wali@nusantara.sch.id',
                'Parent',
                [
                    '/profile',
                    '/academic/grades/report-cards',
                ],
            ],
            'Pustakawan' => [
                'pustakawan@nusantara.sch.id',
                'Pustakawan',
                [
                    '/profile',
                    '/library/books',
                    '/library/categories',
                    '/library/borrowings',
                ],
            ],
            'Petugas Arsip' => [
                'arsip@nusantara.sch.id',
                'Petugas Arsip',
                [
                    '/profile',
                    '/arsip/documents',
                    '/arsip/categories',
                    '/arsip/incoming',
                    '/arsip/outgoing',
                ],
            ],
        ];
    }

    /**
     * Verify that both the student and their linked parent can print/view the student's report card PDF.
     *
     * @return void
     */
    public function test_student_and_parent_can_view_report_card_pdf(): void
    {
        // Fetch the seeded demo student without school scoping.
        $student = Student::withoutGlobalScope('school')->firstOrFail();

        // Log in as the student and confirm access to their own report card PDF.
        $this->post(route('login.process'), ['username' => 'siswa@nusantara.sch.id', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('grades.report-card.print', ['student' => $student->id]))
            ->assertStatus(200);

        // Log out before switching to the parent account.
        $this->post(route('logout'));

        // Log in as the linked parent/guardian and confirm access to their child's report card PDF.
        $this->post(route('login.process'), ['username' => 'wali@nusantara.sch.id', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('grades.report-card.print', ['student' => $student->id]))
            ->assertStatus(200);
    }
}
