<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            // menu_id boleh null: jika menu dihapus permanen, detail tetap ada lewat snapshot nama_menu dan harga.
            $table->foreignId('menu_id')->nullable()->constrained('menu')->nullOnDelete();
            // Snapshot saat checkout, supaya perubahan nama atau harga menu tidak mengubah riwayat pesanan.
            $table->string('nama_menu');
            $table->unsignedInteger('harga');
            $table->unsignedSmallInteger('jumlah');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_pesanan');
    }
};
