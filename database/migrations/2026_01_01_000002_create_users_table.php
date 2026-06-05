<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menggantikan migration `users` bawaan Laravel. Tetap menyertakan
 * password_reset_tokens & sessions agar kompatibel dengan default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('employee_number', 20)->unique();        // NIK
            $table->string('name', 120);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['staff', 'supervisor', 'hr_admin'])->default('staff');

            // RESTRICT: departemen tidak boleh dihapus selama masih punya karyawan.
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();

            // Self-FK rantai approval. null = puncak rantai (mis. direktur).
            // SET NULL: kalau atasan keluar, bawahan tidak ikut terhapus.
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('position', 100)->nullable();
            $table->date('join_date');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->softDeletes(); // jaga integritas histori saat karyawan resign
            $table->timestamps();

            $table->index('role');
            $table->index('is_active');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
