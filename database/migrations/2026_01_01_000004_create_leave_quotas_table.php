<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->smallInteger('year');

            // decimal(5,1): dukung setengah hari, tanpa drift floating-point.
            $table->decimal('allocated_days', 5, 1)->default(0);
            $table->decimal('carried_over_days', 5, 1)->default(0); // sisa tahun lalu
            $table->decimal('used_days', 5, 1)->default(0);

            // Generated column = single source of truth, mustahil drift.
            $table->decimal('remaining_days', 5, 1)
                ->virtualAs('allocated_days + carried_over_days - used_days');

            $table->timestamps();

            // 1 baris saldo per (karyawan, tipe, tahun).
            $table->unique(['user_id', 'leave_type_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_quotas');
    }
};
