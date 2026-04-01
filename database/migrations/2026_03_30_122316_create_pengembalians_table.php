<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalians', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('peminjaman_id')->constrained('peminjamans')->cascadeOnDelete();
            $table->foreignUlid('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal_kembali');
            $table->enum('kondisi_alat', ['baik', 'rusak'])->default('baik');
            $table->decimal('denda', 10, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalians');
    }
};
