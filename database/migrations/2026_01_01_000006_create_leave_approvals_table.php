<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit trail BPM — APPEND-ONLY.
 * Aplikasi tidak pernah UPDATE/DELETE baris di tabel ini; tiap transisi
 * state menambah satu baris baru. Karena itu hanya ada created_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('leave_requests')->restrictOnDelete();

            // SET NULL: log audit harus hidup lebih lama dari actor-nya.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('step', 30)->nullable();               // supervisor | hr
            $table->enum('action', ['submit', 'approve', 'reject', 'cancel']);
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();                 // snapshot kuota / IP saat keputusan

            $table->timestamp('created_at')->useCurrent();        // immutable, tanpa updated_at

            $table->index(['leave_request_id', 'created_at']);
            $table->index('actor_id');
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_approvals');
    }
};
