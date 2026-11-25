<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('ringkasan', 255);
            $table->text('isi');
            $table->string('gambar')->nullable();
            // Video: file unggahan (video) ATAU tautan YouTube (video_url); keduanya opsional.
            $table->string('video')->nullable();
            $table->string('video_url')->nullable();
            // null berarti draf; terisi berarti terbit pada waktu itu.
            $table->timestamp('diterbitkan_pada')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
