<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous Migration: Create Academic Base Tables
 *
 * Creates the foundational lookup and period tables for the Academic module:
 * - `academic_years`: School academic year periods (e.g., 2026/2027) with soft deletes.
 * - `semesters`: Semesters belonging to an academic year (e.g., Ganjil, Genap).
 * - `departments`: Study programs or majors (jurusan/program keahlian).
 * - `grade_levels`: Class grade tiers (e.g., X, XI, XII or 7, 8, 9).
 */
return new class extends Migration {
    /**
     * Run the migrations to create the academic base tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Create academic_years table to track school year periods and which one is active.
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('name', 50)->unique();
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            $table->timestamps();
            $table->softDeletes();
        });

        // Create semesters table linked to academic_years (cascades on parent deletion).
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->string('name', 50);
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            $table->timestamps();
        });

        // Create departments table for academic majors/tracks identified by unique code and UUID.
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        // Create grade_levels table storing distinct grade level codes and display names.
        Schema::create('grade_levels', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations by dropping the academic base tables in dependency order.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop child/dependent tables first before dropping academic_years.
        Schema::dropIfExists('grade_levels');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
    }
};
