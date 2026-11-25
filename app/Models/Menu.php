<?php

namespace App\Models;

use App\Models\Concerns\MembuatSlug;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory, MembuatSlug, SoftDeletes;

    protected $table = 'menu';

    protected $fillable = ['kategori_id', 'nama', 'slug', 'deskripsi', 'harga', 'gambar', 'tersedia', 'populer'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'tersedia' => 'boolean',
            'populer' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    /** Hanya menu yang sedang bisa dipesan (kolom tersedia = true). */
    public function scopeTersedia(Builder $query): void
    {
        $query->where('tersedia', true);
    }

    /** URL gambar di disk publik, atau null bila belum ada gambar atau filenya hilang dari storage. */
    protected function gambarUrl(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->gambar || ! Storage::disk('public')->exists($this->gambar)) {
                return null;
            }

            return Storage::disk('public')->url($this->gambar);
        });
    }
}
