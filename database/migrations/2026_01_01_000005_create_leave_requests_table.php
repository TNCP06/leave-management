<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 20)->unique();       // LR-2026-00042 (jejak dokumen ERP)
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();

            // Antrian approver. null saat pending_hr = masuk antrian HR (role-based).
            $table->foreignId('current_approver_id')->nullable()->constrained('users')->nullOnDelete();

            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_days', 5, 1);                  // SNAPSHOT hari kerja saat submit
            $table->text('reason');
            $table->string('status', 40)->default('draft');       // di-backing oleh state class spatie
            $table->string('attachment_path', 255)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();          // kapan masuk state terminal
            $table->timestamps();

            $table->index(['user_id', 'status']);                 // "pengajuan saya"
            $table->index(['current_approver_id', 'status']);     // antrian supervisor
            $table->index('status');                              // antrian HR / filter global
            $table->index(['start_date', 'end_date']);            // kalender & deteksi overlap
        });

        // CHECK constraint: tanggal akhir tidak boleh sebelum tanggal mulai.
        // Sintaks ALTER TABLE ADD CONSTRAINT khas MySQL/PostgreSQL (MySQL 8.0.16+),
        // jadi di-guard per-driver. Aplikasi menargetkan MySQL; SQLite (kalau dipakai
        // untuk eksperimen cepat) dilewati karena tidak mendukung ALTER ADD CONSTRAINT.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            DB::statement(
                'ALTER TABLE leave_requests ADD CONSTRAINT chk_leave_dates CHECK (end_date >= start_date)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
