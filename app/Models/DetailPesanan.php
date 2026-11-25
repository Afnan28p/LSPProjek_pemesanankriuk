<?php

namespace App\Models;

use Database\Factories\DetailPesananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesanan extends Model
{
    /** @use HasFactory<DetailPesananFactory> */
    use HasFactory;

    protected $table = 'detail_pesanan';

    // nama_menu dan harga adalah snapshot saat checkout, bukan relasi hidup ke tabel menu.
    protected $fillable = ['pesanan_id', 'menu_id', 'nama_menu', 'harga', 'jumlah', 'subtotal'];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'jumlah' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    /** Menu asalnya; withTrashed agar tetap terbaca meski menu sudah di-soft-delete. */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class)->withTrashed();
    }
}
