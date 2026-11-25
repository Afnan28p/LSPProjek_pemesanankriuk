<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            // Satu pesanan bisa punya beberapa pembayaran (upload ulang setelah ditolak).
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            // metode dipetakan ke enum MetodePembayaran, status ke StatusPembayaran.
            $table->string('metode');
            $table->unsignedInteger('jumlah');
            $table->string('nama_pengirim');
            // Path file bukti di disk private (bukan URL publik).
            $table->string('bukti');
            $table->string('status')->default('menunggu')->index();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
