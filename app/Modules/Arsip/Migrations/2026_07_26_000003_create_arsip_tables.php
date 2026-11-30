<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Core\Models\Role;
use Illuminate\Support\Str;

/**
 * Migration to initialize the School Digital Archive (Arsip) module.
 *
 * Seeds the "Petugas Arsip" role and creates the four core archive tables:
 * `archive_categories`, `archive_documents`, `incoming_mails`, and `outgoing_mails`.
 */
return new class extends Migration {
    /**
     * Run the migrations to create the archive role and database tables.
     *
     * @return void
     */
    public function up(): void
    {
        // 1. Create the "Petugas Arsip" role if it does not already exist.
        Role::firstOrCreate(
            ['name' => 'Petugas Arsip'],
            [
                'uuid' => (string) Str::uuid(),
                'guard_name' => 'web'
            ]
        );

        // 2. Create archive_categories table to group digital documents.
        Schema::create('archive_categories', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Create archive_documents table for uploaded digital files and metadata.
        Schema::create('archive_documents', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('category_id')->constrained('archive_categories')->onDelete('cascade');
            $table->string('title', 255);
            $table->date('document_date');
            $table->string('file_path', 255);
            $table->text('description')->nullable();
            $table->string('tags', 255)->nullable(); // comma-separated tags
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });

        // 4. Create incoming_mails table for logging letters received by the school.
        Schema::create('incoming_mails', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('mail_number', 100);
            $table->string('sender', 255);
            $table->string('subject', 255);
            $table->date('mail_date');
            $table->date('received_date');
            $table->string('file_path', 255)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 5. Create outgoing_mails table for logging letters sent by the school.
        Schema::create('outgoing_mails', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('mail_number', 100);
            $table->string('recipient', 255);
            $table->string('subject', 255);
            $table->date('mail_date');
            $table->string('file_path', 255)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations by dropping archive tables and removing the archive officer role.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop tables in reverse dependency order to satisfy foreign key constraints.
        Schema::dropIfExists('outgoing_mails');
        Schema::dropIfExists('incoming_mails');
        Schema::dropIfExists('archive_documents');
        Schema::dropIfExists('archive_categories');
        Role::where('name', 'Petugas Arsip')->delete();
    }
};
