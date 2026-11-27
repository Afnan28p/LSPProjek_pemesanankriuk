<?php

namespace App\Models;

use App\Models\Concerns\MembuatSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Pengumuman extends Model
{
    use HasFactory, MembuatSlug;

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul', 'slug', 'ringkasan', 'isi', 'gambar', 'video', 'video_url', 'diterbitkan_pada', 'user_id',
    ];

    protected function casts(): array
    {
        return ['diterbitkan_pada' => 'datetime'];
    }

    public function kolomSumberSlug(): string
    {
        return 'judul';
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Yang sudah terbit: diterbitkan_pada terisi dan waktunya sudah lewat. Draf (null) dan terjadwal tidak ikut. */
    public function scopeTerbit(Builder $query): void
    {
        $query->whereNotNull('diterbitkan_pada')->where('diterbitkan_pada', '<=', now());
    }

    /**
     * Dua sumber gambar: gambar bawaan seeder di public/images/... (path diawali "images/") dan unggahan admin di disk
     * "public" (storage/app/public). null bila berkasnya tidak ada, sehingga view menampilkan pengganti.
     * Gambar bawaan tidak pernah terhapus oleh SimpanPengumuman, karena penghapusan hanya bekerja di disk "public".
     */
    protected function gambarUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->gambar && str_starts_with($this->gambar, 'images/')) {
                return is_file(public_path($this->gambar)) ? asset($this->gambar) : null;
            }

            return $this->urlDariStorage($this->gambar);
        });
    }

    /**
     * Sumber video untuk halaman publik:
     * - tautan YouTube (video_url) menjadi URL embed youtube-nocookie;
     * - jika tidak ada, file video unggahan menjadi URL di disk publik;
     * - null bila tidak ada video yang valid. Tautan yang bukan YouTube diabaikan (bukan dipasang ke iframe).
     */
    protected function videoSrc(): Attribute
    {
        return Attribute::get(function () {
            if ($this->video_url) {
                $id = $this->idYoutube($this->video_url);

                if ($id !== null) {
                    return "https://www.youtube-nocookie.com/embed/{$id}";
                }
            }

            return $this->urlDariStorage($this->video);
        });
    }

    /** true bila videoSrc adalah embed YouTube (dipasang di iframe), false bila file video unggahan (dipasang di <video>). */
    public function videoYoutube(): bool
    {
        return $this->video_url !== null && $this->idYoutube($this->video_url) !== null;
    }

    /**
     * Isi pengumuman dipecah menjadi paragraf (dipisah baris kosong). Tiap paragraf HARUS ditampilkan dengan {{ }}
     * (di-escape) di view: isi berasal dari admin dan diperlakukan sebagai teks biasa, bukan HTML, sehingga tag
     * seperti <script> tampil apa adanya dan tidak pernah dijalankan.
     *
     * @return array<int, string>
     */
    public function paragrafIsi(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R{2,}/', trim($this->isi))),
            fn (string $p) => $p !== '',
        ));
    }

    private function urlDariStorage(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /** Mengambil ID 11 karakter dari youtube.com/watch?v=, youtu.be/, /embed/, atau /shorts/. Selain itu null. */
    public static function idYoutube(string $url): ?string
    {
        $pola = '~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';

        return preg_match($pola, trim($url), $cocok) ? $cocok[1] : null;
    }
}
