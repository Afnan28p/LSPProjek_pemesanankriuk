<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;

class BerandaController extends Controller
{
    /** Banyaknya menu populer dan pengumuman di beranda. */
    private const MAKS_POPULER = 6;

    private const MAKS_PENGUMUMAN = 3;

    public function index(): View
    {
        return view('beranda', [
            // Tiga query tetap, berapa pun banyaknya data: kategori, menu populer (+ kategorinya), dan pengumuman.
            // with('kategori') memuat kategori semua kartu sekaligus, bukan satu query per kartu (N+1).
            'kategori' => Kategori::query()->orderBy('urutan')->orderBy('nama')->get(),
            'populer' => Menu::query()->tersedia()->where('populer', true)->with('kategori')->orderBy('nama')->limit(self::MAKS_POPULER)->get(),
            'pengumuman' => Pengumuman::query()->terbit()->latest('diterbitkan_pada')->limit(self::MAKS_PENGUMUMAN)->get(),

            // File media hero diletakkan sendiri oleh pemilik proyek (lihat README.txt di public/videos dan public/images).
            // Bila belum ada, halaman memakai pengganti, bukan menampilkan video rusak.
            'videoAda' => is_file(public_path('videos/hero.mp4')),
            'posterAda' => is_file(public_path('images/hero-poster.jpg')),
        ]);
    }
}
