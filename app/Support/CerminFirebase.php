<?php

namespace App\Support;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyalin data MySQL ke Firestore. ID dokumen = ID baris MySQL, jadi menyalin berulang hanya menimpa dokumen yang sama.
 *
 * Jalur otomatis (observer model) tidak pernah melempar galat: kegagalan Firebase hanya dicatat ke log, supaya admin tetap
 * bisa menyimpan menu atau pengumuman saat internet putus. Perintah kriyuk:firebase-sinkron justru melempar galat agar
 * terlihat.
 */
class CerminFirebase
{
    public function __construct(private Firestore $firestore) {}

    public function aktif(): bool
    {
        return config('firebase.cermin') === true && $this->firestore->berkasKunciAda();
    }

    /** Menyalin satu model. Pengumuman yang belum terbit (draf atau terjadwal) tidak disalin dan dihapus bila sudah ada. */
    public function salin(Model $model): void
    {
        if (! $this->aktif()) {
            return;
        }

        $this->tanpaGalat($model, fn () => $this->tulis($model));
    }

    public function hapus(Model $model): void
    {
        if (! $this->aktif()) {
            return;
        }

        $this->tanpaGalat($model, fn () => $this->firestore->hapus($this->koleksi($model), $model->getKey()));
    }

    /**
     * Menyalin semua data yang layak tampil di publik (kategori, menu yang belum dihapus, pengumuman terbit).
     *
     * @return array{kategori: int, menu: int, pengumuman: int}
     */
    public function sinkronSemua(): array
    {
        $hitung = ['kategori' => 0, 'menu' => 0, 'pengumuman' => 0];

        foreach (Kategori::query()->lazy() as $kategori) {
            $this->tulis($kategori);
            $hitung['kategori']++;
        }

        foreach (Menu::query()->with('kategori')->lazy() as $menu) {
            $this->tulis($menu);
            $hitung['menu']++;
        }

        foreach (Pengumuman::query()->terbit()->lazy() as $pengumuman) {
            $this->tulis($pengumuman);
            $hitung['pengumuman']++;
        }

        return $hitung;
    }

    private function tulis(Model $model): void
    {
        if ($model instanceof Pengumuman && ! $this->sudahTerbit($model)) {
            $this->firestore->hapus($this->koleksi($model), $model->getKey());

            return;
        }

        $this->firestore->simpan($this->koleksi($model), $model->getKey(), $this->data($model));
    }

    private function sudahTerbit(Pengumuman $p): bool
    {
        return $p->diterbitkan_pada !== null && $p->diterbitkan_pada->lte(now());
    }

    private function koleksi(Model $model): string
    {
        return match (true) {
            $model instanceof Kategori => config('firebase.koleksi.kategori'),
            $model instanceof Menu => config('firebase.koleksi.menu'),
            $model instanceof Pengumuman => config('firebase.koleksi.pengumuman'),
            default => throw new \InvalidArgumentException('Model tidak dicerminkan: '.$model::class),
        };
    }

    /** Isi dokumen. Yang disimpan path gambar (bukan URL), karena URL lokal seperti localhost tidak berguna di luar komputer ini. */
    private function data(Model $model): array
    {
        return match (true) {
            $model instanceof Kategori => [
                'id' => $model->id,
                'nama' => $model->nama,
                'slug' => $model->slug,
                'urutan' => $model->urutan,
            ],
            $model instanceof Menu => [
                'id' => $model->id,
                'nama' => $model->nama,
                'slug' => $model->slug,
                'deskripsi' => $model->deskripsi,
                'harga' => $model->harga,
                'gambar' => $model->gambar,
                'tersedia' => $model->tersedia,
                'populer' => $model->populer,
                'kategori_id' => $model->kategori_id,
                'kategori_nama' => $model->kategori->nama,
                'kategori_slug' => $model->kategori->slug,
                'diperbarui_pada' => $model->updated_at,
            ],
            $model instanceof Pengumuman => [
                'id' => $model->id,
                'judul' => $model->judul,
                'slug' => $model->slug,
                'ringkasan' => $model->ringkasan,
                'isi' => $model->isi,
                'gambar' => $model->gambar,
                'video_url' => $model->video_url,
                'diterbitkan_pada' => $model->diterbitkan_pada,
            ],
        };
    }

    private function tanpaGalat(Model $model, callable $kerjakan): void
    {
        try {
            // Menu butuh kategorinya untuk isi dokumen; dimuat di sini agar aman dari larangan lazy loading.
            if ($model instanceof Menu) {
                $model->loadMissing('kategori');
            }

            $kerjakan();
        } catch (Throwable $e) {
            Log::warning('Cermin Firebase gagal untuk '.class_basename($model).' #'.$model->getKey().': '.$e->getMessage());
        }
    }
}
