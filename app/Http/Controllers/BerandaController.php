<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Contracts\View\View;

class BerandaController extends Controller
{
    /** Banyaknya menu populer di beranda. */
    private const MAKS_POPULER = 6;

    public function index(): View
    {
        return view('beranda', [
            // Kategori dan pengumuman datang dari View composer (AppServiceProvider), dipakai bersama dengan header.
            // with('kategori') memuat kategori semua kartu sekaligus, bukan satu query per kartu (N+1).
            'populer' => Menu::query()->tersedia()->where('populer', true)->with('kategori')->orderBy('nama')->limit(self::MAKS_POPULER)->get(),

            // File media hero diletakkan sendiri oleh pemilik proyek (lihat README.txt di public/videos dan public/images).
            // Bila belum ada, halaman memakai pengganti, bukan menampilkan video rusak.
            'videoAda' => is_file(public_path('videos/hero.mp4')),
            'posterAda' => is_file(public_path('images/hero-poster.jpg')),
        ]);
    }
}
