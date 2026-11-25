<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            // Akun yang punya pesanan tidak boleh terhapus begitu saja (riwayat transaksi).
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('tipe_layanan');
            $table->string('catatan', 255)->nullable();
            $table->unsignedInteger('total');
            // Nilai dipetakan ke enum App\Enums\StatusPesanan.
            $table->string('status')->index();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();

            // Dipakai halaman "Pesanan saya" (filter pesanan milik user per status).
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
