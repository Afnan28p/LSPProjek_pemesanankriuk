<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah kolom Kriuk ke tabel users bawaan Laravel (tabel tidak dibuat ulang).
     * role dan status_akun disimpan sebagai string; nilainya dipetakan ke enum App\Enums\Role dan StatusAkun.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('no_hp', 20)->after('email');
            $table->string('role')->default('pelanggan')->index()->after('no_hp');
            $table->string('status_akun')->default('menunggu')->index()->after('role');
            $table->text('catatan_verifikasi')->nullable()->after('status_akun');
            $table->timestamp('diverifikasi_pada')->nullable()->after('catatan_verifikasi');
            // Admin yang memverifikasi; jika akun adminnya dihapus, riwayat tetap ada (kolom menjadi null).
            $table->foreignId('diverifikasi_oleh')->nullable()->after('diverifikasi_pada')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn(['no_hp', 'role', 'status_akun', 'catatan_verifikasi', 'diverifikasi_pada']);
        });
    }
};
