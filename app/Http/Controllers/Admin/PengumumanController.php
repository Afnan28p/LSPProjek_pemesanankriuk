<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengumumanRequest;
use App\Http\Requests\UpdatePengumumanRequest;
use App\Models\Pengumuman;
use App\Support\SimpanPengumuman;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin mengelola pengumuman: daftar, tambah, ubah, hapus. */
class PengumumanController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): View|RedirectResponse
    {
        $cari = trim((string) $request->query('q'));

        // Kolom isi (panjang) tidak diambil di daftar.
        $query = Pengumuman::query()->select(['id', 'judul', 'slug', 'ringkasan', 'gambar', 'video', 'video_url', 'diterbitkan_pada', 'created_at']);

        if ($cari !== '') {
            // % dan _ dari pengunjung dianggap huruf biasa, bukan karakter pencarian SQL.
            $query->where('judul', 'like', '%'.addcslashes($cari, '%_\\').'%');
        }

        $pengumuman = $query->latest()->orderByDesc('id')->paginate(self::PER_HALAMAN)->withQueryString();

        if ($pengumuman->lastPage() >= 1 && $pengumuman->currentPage() > $pengumuman->lastPage()) {
            return redirect()->route('admin.pengumuman.index', array_filter(['q' => $cari, 'page' => $pengumuman->lastPage()]));
        }

        return view('admin.pengumuman.index', ['pengumuman' => $pengumuman, 'cari' => $cari]);
    }

    public function create(): View
    {
        return view('admin.pengumuman.form', ['pengumuman' => new Pengumuman]);
    }

    public function store(StorePengumumanRequest $request, SimpanPengumuman $simpan): RedirectResponse
    {
        $pengumuman = $simpan->buat($request->user(), $request->dataPengumuman(), $request->file('gambar'), $request->file('video'));

        return redirect()->route('admin.pengumuman.index')->with('success', $this->pesanSimpan($pengumuman, 'ditambahkan'));
    }

    public function edit(Pengumuman $pengumuman): View
    {
        return view('admin.pengumuman.form', ['pengumuman' => $pengumuman]);
    }

    public function update(UpdatePengumumanRequest $request, Pengumuman $pengumuman, SimpanPengumuman $simpan): RedirectResponse
    {
        $simpan->ubah(
            $pengumuman, $request->dataPengumuman(), $request->file('gambar'), $request->file('video'),
            $request->boolean('hapus_gambar'), $request->boolean('hapus_video'),
        );

        return redirect()->route('admin.pengumuman.index')->with('success', $this->pesanSimpan($pengumuman, 'diperbarui'));
    }

    public function destroy(Pengumuman $pengumuman, SimpanPengumuman $simpan): RedirectResponse
    {
        $simpan->hapus($pengumuman);

        return redirect()->route('admin.pengumuman.index')->with('success', "Pengumuman \"{$pengumuman->judul}\" dihapus.");
    }

    private function pesanSimpan(Pengumuman $p, string $kata): string
    {
        $status = $p->diterbitkan_pada === null ? 'disimpan sebagai draf' : ($p->diterbitkan_pada->isFuture() ? 'dijadwalkan' : 'terbit');

        return "Pengumuman \"{$p->judul}\" {$kata} ({$status}).";
    }
}
