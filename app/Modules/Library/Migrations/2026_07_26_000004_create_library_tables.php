<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Core\Models\Role;
use Illuminate\Support\Str;

/**
 * Migration to initialize the School Library (Perpustakaan) module.
 *
 * Seeds the "Pustakawan" (Librarian) role and creates the three library tables:
 * `library_categories`, `library_books`, and `library_borrowings`.
 */
return new class extends Migration {
    /**
     * Run the migrations to create the librarian role and library schema.
     *
     * @return void
     */
    public function up(): void
    {
        // 1. Create the "Pustakawan" role if it does not already exist.
        Role::firstOrCreate(
            ['name' => 'Pustakawan'],
            [
                'uuid' => (string) Str::uuid(),
                'guard_name' => 'web'
            ]
        );

        // 2. Create library_categories table for grouping library books.
        Schema::create('library_categories', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Create library_books table for catalog metadata, stock counts, and rack locations.
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('category_id')->constrained('library_categories')->onDelete('cascade');
            $table->string('title', 255);
            $table->string('author', 150);
            $table->string('publisher', 150)->nullable();
            $table->integer('publish_year')->nullable();
            $table->string('isbn', 50)->nullable();
            $table->string('barcode', 50)->nullable();
            $table->integer('total_copies')->default(1);
            $table->integer('available_copies')->default(1);
            $table->string('location_rack', 100)->nullable();
            $table->string('status', 30)->default('available'); // available, maintenance, lost
            $table->timestamps();
        });

        // 4. Create library_borrowings table to track member book loans, due dates, and fines.
        Schema::create('library_borrowings', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('book_id')->constrained('library_books')->onDelete('cascade');
            $table->foreignId('member_id')->constrained('users')->onDelete('cascade');
            $table->date('borrow_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->string('status', 30)->default('borrowed'); // borrowed, returned, overdue
            $table->decimal('fine_amount', 12, 2)->default(0.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations by dropping library tables and removing the librarian role.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop tables in reverse dependency order to respect foreign key constraints.
        Schema::dropIfExists('library_borrowings');
        Schema::dropIfExists('library_books');
        Schema::dropIfExists('library_categories');
        Role::where('name', 'Pustakawan')->delete();
    }
};
