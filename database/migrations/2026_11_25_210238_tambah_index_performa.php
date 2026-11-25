<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks tambahan hasil audit performa (Langkah 35). Diukur dengan EXPLAIN pada 20.000 pesanan sintetis:
 * - pesanan(status, created_at): daftar admin per tab ("WHERE status IN (...) ORDER BY created_at") tidak perlu "Using filesort".
 * - pesanan(created_at): tab "Semua", filter tanggal, dan statistik dashboard (rentang waktu) tidak memindai seluruh tabel.
 * - pesanan(user_id, created_at): "Pesanan saya" (milik satu pelanggan, urut terbaru).
 * - pembayaran(status, created_at): antrean verifikasi pembayaran ("WHERE status = 'menunggu' ORDER BY created_at").
 * Indeks lama (status; user_id, status) dibiarkan karena masih dipakai untuk hitungan per status dan kondisi lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->index('created_at', 'pesanan_created_at_index');
            $table->index(['status', 'created_at'], 'pesanan_status_created_at_index');
            $table->index(['user_id', 'created_at'], 'pesanan_user_id_created_at_index');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'pembayaran_status_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropIndex('pesanan_created_at_index');
            $table->dropIndex('pesanan_status_created_at_index');
            $table->dropIndex('pesanan_user_id_created_at_index');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex('pembayaran_status_created_at_index');
        });
    }
};
