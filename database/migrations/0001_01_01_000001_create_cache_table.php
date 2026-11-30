<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create Laravel's database cache tables.
 *
 * Provides `cache` for storing serialized cached entries and `cache_locks`
 * for coordinating atomic locks across concurrent requests or workers.
 */
return new class extends Migration
{
    /**
     * Run the migrations to create the `cache` and `cache_locks` tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Store key-value cache items with an indexed UNIX expiration timestamp.
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        // Store distributed atomic lock records to prevent race conditions.
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });
    }

    /**
     * Reverse the migrations by dropping the `cache` and `cache_locks` tables.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
