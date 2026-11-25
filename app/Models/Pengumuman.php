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

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlDariStorage($this->gambar));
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

    private function urlDariStorage(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /** Mengambil ID 11 karakter dari youtube.com/watch?v=, youtu.be/, /embed/, atau /shorts/. Selain itu null. */
    private function idYoutube(string $url): ?string
    {
        $pola = '~^https?://(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#/].*)?$~';

        return preg_match($pola, trim($url), $cocok) ? $cocok[1] : null;
    }
}
