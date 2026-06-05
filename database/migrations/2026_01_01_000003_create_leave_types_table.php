<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();                 // annual, sick, unpaid
            $table->string('name', 80);
            $table->boolean('requires_quota')->default(true);     // unpaid leave tidak potong kuota
            $table->boolean('requires_attachment')->default(false); // cuti sakit butuh surat dokter
            $table->decimal('default_quota_days', 5, 1)->nullable(); // alokasi default tahunan
            $table->unsignedInteger('max_consecutive_days')->nullable(); // batas kebijakan
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
