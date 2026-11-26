<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Mengisi kolom slug otomatis dari kolom sumber (nama atau judul) dan menjamin slug unik.
 *
 * - creating: slug dibuat bila belum diisi.
 * - updating: slug dibuat ulang hanya bila kolom sumber berubah dan slug tidak diubah manual.
 * - Bentrok diselesaikan dengan akhiran angka: "ayam-kriyuk", "ayam-kriyuk-2", "ayam-kriyuk-3", ...
 *
 * Batas: dua permintaan yang benar-benar bersamaan bisa memilih slug yang sama; kolom slug punya
 * unique index di database, jadi yang kedua gagal dengan error (bukan menimpa data).
 */
trait MembuatSlug
{
    protected static function bootMembuatSlug(): void
    {
        static::creating(function (Model $model) {
            if (blank($model->slug)) {
                $model->slug = $model->buatSlugUnik((string) $model->{$model->kolomSumberSlug()});
            }
        });

        static::updating(function (Model $model) {
            $sumber = $model->kolomSumberSlug();

            if ($model->isDirty($sumber) && ! $model->isDirty('slug')) {
                $model->slug = $model->buatSlugUnik((string) $model->{$sumber});
            }
        });
    }

    /** Kolom yang dijadikan dasar slug. Model boleh menimpanya (Pengumuman memakai "judul"). */
    public function kolomSumberSlug(): string
    {
        return 'nama';
    }

    protected function buatSlugUnik(string $teks): string
    {
        $dasar = Str::slug($teks) ?: Str::slug(class_basename($this));
        $slug = $dasar;
        $urutan = 2;

        while ($this->slugSudahDipakai($slug)) {
            $slug = $dasar.'-'.$urutan++;
        }

        return $slug;
    }

    private function slugSudahDipakai(string $slug): bool
    {
        $query = $this->newQuery()->where('slug', $slug);

        // Baris yang sudah di-soft-delete tetap memegang slugnya di database (unique index).
        if (in_array(SoftDeletes::class, class_uses_recursive($this), true)) {
            $query->withTrashed();
        }

        // Saat update, slug milik baris itu sendiri tidak dianggap bentrok.
        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        return $query->exists();
    }
}
