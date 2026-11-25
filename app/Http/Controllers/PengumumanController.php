<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Contracts\View\View;

/** Pengumuman untuk umum (tamu maupun pelanggan). Yang tampil hanya yang sudah terbit. */
class PengumumanController extends Controller
{
    private const PER_HALAMAN = 6;

    public function index(): View
    {
        // Daftar tidak menampilkan penulis, jadi tidak ada relasi yang perlu dimuat. Kolom isi (panjang) tidak diambil.
        $pengumuman = Pengumuman::query()
            ->terbit()
            ->select(['id', 'judul', 'slug', 'ringkasan', 'gambar', 'diterbitkan_pada'])
            ->latest('diterbitkan_pada')->orderByDesc('id')
            ->paginate(self::PER_HALAMAN);

        return view('pengumuman.index', ['pengumuman' => $pengumuman]);
    }

    public function show(string $slug): View
    {
        // terbit() dipakai juga di sini: draf dan pengumuman terjadwal sama seperti yang tidak ada (404),
        // jadi isi draf tidak bocor lewat tebakan slug.
        $pengumuman = Pengumuman::query()->terbit()->with('penulis')->where('slug', $slug)->firstOrFail();

        return view('pengumuman.show', ['pengumuman' => $pengumuman]);
    }
}
