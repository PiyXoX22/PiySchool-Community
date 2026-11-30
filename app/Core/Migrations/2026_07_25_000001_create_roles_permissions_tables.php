<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Database migration for creating Role-Based Access Control (RBAC) tables.
 *
 * This migration sets up the four foundational tables used to manage user
 * authorization across PiySchool Community Edition:
 * - `roles`: Stores user roles (e.g., Super Admin, Admin, Teacher, Student).
 * - `permissions`: Stores granular capabilities grouped by module (e.g., `users.create`).
 * - `permission_role`: Pivot table linking roles to their assigned permissions.
 * - `role_user`: Pivot table linking users to their assigned roles.
 */
return new class extends Migration {
    /**
     * Run the migrations to create the RBAC tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Create the `roles` table to define named user roles per authentication guard.
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            // Publicly safe UUID identifier for external references or APIs.
            $table->char('uuid', 36)->unique();
            // Unique role name (e.g., "Super Admin", "Teacher").
            $table->string('name', 100)->unique();
            // Authentication guard that this role applies to (defaults to "web").
            $table->string('guard_name', 50)->default('web');
            $table->timestamps();
        });

        // Create the `permissions` table to store individual access rights grouped by module.
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            // Publicly safe UUID identifier for external references or APIs.
            $table->char('uuid', 36)->unique();
            // Logical module or feature group name (e.g., "academic", "finance").
            $table->string('module', 100);
            // Unique permission key checked by middleware/policies (e.g., "students.view").
            $table->string('name', 100)->unique();
            // Authentication guard that this permission applies to (defaults to "web").
            $table->string('guard_name', 50)->default('web');
            $table->timestamps();
        });

        // Create the `permission_role` many-to-many pivot table linking permissions to roles.
        Schema::create('permission_role', function (Blueprint $table) {
            // Delete pivot rows automatically if the referenced permission is removed.
            $table->foreignId('permission_id')->constrained('permissions')->onDelete('cascade');
            // Delete pivot rows automatically if the referenced role is removed.
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            // Composite primary key prevents duplicate permission assignments on the same role.
            $table->primary(['permission_id', 'role_id']);
        });

        // Create the `role_user` many-to-many pivot table assigning roles to users.
        Schema::create('role_user', function (Blueprint $table) {
            // Delete pivot rows automatically if the referenced role is removed.
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            // Delete pivot rows automatically if the referenced user is removed.
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            // Composite primary key prevents assigning the same role twice to one user.
            $table->primary(['role_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations by dropping all RBAC tables in dependency order.
     *
     * Pivot tables (`role_user`, `permission_role`) are dropped before parent
     * tables (`permissions`, `roles`) to satisfy foreign key constraints.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
