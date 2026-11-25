<?php

namespace App\Support;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menyimpan, mengubah, menghapus (soft delete), dan memulihkan menu beserta gambarnya di disk "public".
 *
 * - Gambar baru disimpan dulu dan dihapus lagi bila database gagal; gambar lama baru dihapus SETELAH database berhasil.
 * - Menghapus menu adalah soft delete dan gambarnya SENGAJA dipertahankan, supaya menu bisa dipulihkan lengkap dengan
 *   gambarnya. Riwayat pesanan aman karena detail pesanan menyimpan snapshot nama dan harga.
 */
class SimpanMenu
{
    public const FOLDER = 'menu';

    /** @param array{kategori_id: int, nama: string, deskripsi: string, harga: int, tersedia: bool, populer: bool} $data */
    public function buat(array $data, ?UploadedFile $gambar): Menu
    {
        $baru = null;

        try {
            return DB::transaction(function () use ($data, $gambar, &$baru) {
                return Menu::create($data + ['gambar' => $gambar ? $baru = $gambar->store(self::FOLDER, 'public') : null]);
            });
        } catch (Throwable $e) {
            $this->hapusFile($baru);

            throw $e;
        }
    }

    /** @param array{kategori_id: int, nama: string, deskripsi: string, harga: int, tersedia: bool, populer: bool} $data */
    public function ubah(Menu $menu, array $data, ?UploadedFile $gambar, bool $hapusGambar): Menu
    {
        $baru = null;
        $lama = null;

        try {
            DB::transaction(function () use ($menu, $data, $gambar, $hapusGambar, &$baru, &$lama) {
                if ($gambar || $hapusGambar) {
                    $lama = $menu->gambar;
                    $data['gambar'] = $gambar ? $baru = $gambar->store(self::FOLDER, 'public') : null;
                }

                $menu->update($data);
            });
        } catch (Throwable $e) {
            $this->hapusFile($baru);

            throw $e;
        }

        $this->hapusFile($lama);

        return $menu;
    }

    /** Soft delete: baris tetap ada (dengan deleted_at), gambar dipertahankan. */
    public function hapus(Menu $menu): void
    {
        $menu->delete();
    }

    public function pulihkan(Menu $menu): void
    {
        $menu->restore();
    }

    /** Kategori hanya boleh dihapus bila tidak punya menu sama sekali, termasuk menu yang sudah di-soft-delete (FK restrict). */
    public function hapusKategori(Kategori $kategori): ?int
    {
        return DB::transaction(function () use ($kategori) {
            $jumlah = Menu::withTrashed()->where('kategori_id', $kategori->getKey())->lockForUpdate()->count();

            if ($jumlah > 0) {
                return $jumlah;
            }

            $kategori->delete();

            return null;
        });
    }

    private function hapusFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
