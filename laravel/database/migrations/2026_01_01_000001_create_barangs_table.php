<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama_barang', 120);
            $table->string('model_barang', 120);
            // SN wajib manual dan unik di level database (tidak boleh dobel)
            $table->string('sn_barang', 100)->unique();
            $table->string('pengguna', 120)->nullable();
            $table->string('gambar')->nullable();
            $table->string('qrcode', 255);
            $table->date('tanggal');
            $table->enum('status_barang', [
                'Tersedia',
                'Digunakan',
                'Perbaikan',
                'Rusak',
                'Hilang',
            ])->default('Tersedia');
            $table->timestamps();

            $table->index(['nama_barang', 'model_barang']);
            $table->index('status_barang');
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barangs');
    }
};
