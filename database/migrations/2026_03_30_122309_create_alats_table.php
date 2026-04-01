<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alats', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('kategori_id')->constrained('kategoris')->cascadeOnDelete();
            $table->string('nama_alat');
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('stok')->default(1);
            $table->unsignedInteger('stok_tersedia')->default(1);
            $table->enum('kondisi', ['baik', 'rusak', 'maintenance'])->default('baik');
            $table->string('foto')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alats');
    }
};
