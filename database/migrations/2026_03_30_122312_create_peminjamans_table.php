<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjamans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('kode_peminjaman')->unique();
            $table->foreignUlid('peminjam_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('alat_id')->constrained('alats')->cascadeOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali_rencana');
            $table->date('tanggal_kembali_aktual')->nullable();
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dipinjam', 'dikembalikan'])->default('menunggu');
            $table->text('tujuan');
            $table->text('catatan_petugas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjamans');
    }
};
