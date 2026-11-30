<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Root database seeder executed by `php artisan db:seed`.
 *
 * Delegates seeding to `CommunityDemoSeeder` to populate the single-school
 * demo environment for PiySchool Community Edition.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database for PiySchool Community Edition (Single-School).
     *
     * @return void
     */
    public function run(): void
    {
        // Run the Community Edition demo seeder (school, roles, users, academics, library, archive).
        $this->call([
            CommunityDemoSeeder::class,
        ]);
    }
}
