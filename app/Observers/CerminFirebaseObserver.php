<?php

namespace App\Observers;

use App\Support\CerminFirebase;
use Illuminate\Database\Eloquent\Model;

/** Dipasang ke Kategori, Menu, dan Pengumuman (lihat AppServiceProvider). Saat cermin mati, semua method langsung kembali. */
class CerminFirebaseObserver
{
    public function __construct(private CerminFirebase $cermin) {}

    public function saved(Model $model): void
    {
        $this->cermin->salin($model);
    }

    /** Menu memakai soft delete: dihapus berarti hilang dari Firestore. Dipulihkan (restore) sudah lewat saved(), jadi tersalin lagi. */
    public function deleted(Model $model): void
    {
        $this->cermin->hapus($model);
    }
}
