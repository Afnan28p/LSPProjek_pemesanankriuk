<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Katalog menu untuk umum (tamu maupun pelanggan). */
class MenuController extends Controller
{
    private const PER_HALAMAN = 12;

    private const URUTAN = ['populer', 'termurah', 'termahal'];

    public function index(Request $request): View|RedirectResponse
    {
        $semuaKategori = Kategori::query()->orderBy('urutan')->orderBy('nama')->get();

        // Parameter dari URL selalu dianggap tidak tepercaya: tipe dicek, nilai tak dikenal diabaikan.
        $slug = $request->query('kategori');
        $kategoriAktif = is_string($slug) ? $semuaKategori->firstWhere('slug', $slug) : null;

        $cari = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $urutan = in_array($request->query('urutan'), self::URUTAN, true) ? $request->query('urutan') : 'populer';

        $query = Menu::query()->with('kategori');

        if ($kategoriAktif) {
            $query->where('kategori_id', $kategoriAktif->getKey());
        }

        if ($cari !== '') {
            // % dan _ dari pengunjung dianggap huruf biasa, bukan karakter pencarian SQL.
            $query->where('nama', 'like', '%'.addcslashes($cari, '%_\\').'%');
        }

        // Menu yang masih tersedia selalu di depan; yang "Habis" di belakang, apa pun urutan yang dipilih.
        $query->orderByDesc('tersedia');

        match ($urutan) {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default => $query->orderByDesc('populer'),
        };

        $query->orderBy('nama')->orderBy('id');

        // with('kategori') memuat kategori semua kartu sekaligus (bukan satu query per kartu).
        $menu = $query->paginate(self::PER_HALAMAN)->withQueryString();

        // Halaman yang diminta melewati halaman terakhir (misalnya dari tautan lama): pindah ke halaman terakhir.
        if ($menu->lastPage() >= 1 && $menu->currentPage() > $menu->lastPage()) {
            return redirect()->route('menu', $this->parameter($kategoriAktif?->slug, $cari, $urutan) + ['page' => $menu->lastPage()]);
        }

        return view('menu.index', [
            'menu' => $menu,
            'kategori' => $semuaKategori,
            'kategoriAktif' => $kategoriAktif,
            'cari' => $cari,
            'urutan' => $urutan,
            'adaFilter' => $kategoriAktif !== null || $cari !== '',
        ]);
    }

    /** Parameter URL yang tidak bernilai bawaan, supaya tautan tetap pendek. */
    private function parameter(?string $kategori, string $cari, string $urutan): array
    {
        return array_filter([
            'kategori' => $kategori,
            'q' => $cari !== '' ? $cari : null,
            'urutan' => $urutan !== 'populer' ? $urutan : null,
        ]);
    }
}
