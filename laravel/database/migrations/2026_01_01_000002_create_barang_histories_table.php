<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barangs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('diubah_oleh', 120);
            $table->string('aksi', 40); // 'Dibuat' | 'Perubahan Data' | 'Status Diubah'
            $table->string('pengguna_sebelum', 120)->nullable();
            $table->string('pengguna_sesudah', 120)->nullable();
            $table->string('status_sebelum', 30)->nullable();
            $table->string('status_sesudah', 30);
            $table->timestamp('tanggal_perubahan')->useCurrent();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index(['barang_id', 'tanggal_perubahan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_histories');
    }
};
