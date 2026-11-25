<?php

namespace App\Models;

use App\Models\Concerns\MembuatSlug;
use Database\Factories\KategoriFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    /** @use HasFactory<KategoriFactory> */
    use HasFactory, MembuatSlug;

    protected $table = 'kategori';

    protected $fillable = ['nama', 'slug', 'urutan'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function menu(): HasMany
    {
        return $this->hasMany(Menu::class);
    }
}
