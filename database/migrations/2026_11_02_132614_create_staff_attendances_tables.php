<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the `staff_attendances` table.
 *
 * Tracks daily check-in and check-out attendance records for teachers and
 * school staff members, including attendance method (manual, QR, selfie, machine),
 * IP address auditing, and uniqueness per school, user, and date.
 */
return new class extends Migration
{
    /**
     * Run the migrations to create the `staff_attendances` table.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('staff_attendances', function (Blueprint $table) {
            // Primary key and public UUID identifier
            $table->id();
            $table->char('uuid', 36)->unique();

            // Tenant school reference and staff user account (Teacher or Employee)
            $table->unsignedBigInteger('school_id')->index();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Teacher or Staff user account

            // Attendance date and daily check-in / check-out timestamps
            $table->date('date')->index();
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();

            // Attendance status and optional remarks
            $table->enum('status', ['present', 'late', 'sick', 'permission', 'absent'])->default('present');
            $table->text('notes')->nullable();

            // Audit trail: client IP, capture method, and admin/operator who recorded the entry
            $table->string('ip_address', 45)->nullable();
            $table->string('method', 50)->default('manual'); // manual, qr, selfie, machine
            $table->foreignId('recorded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Prevent duplicate attendance records for the same user in the same school on the same day
            $table->unique(['school_id', 'user_id', 'date'], 'uniq_staff_att_school_user_date');
            // Cascade delete attendance records if the parent school is removed
            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations by dropping the `staff_attendances` table.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_attendances');
    }
};
