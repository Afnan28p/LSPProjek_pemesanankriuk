<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKategoriRequest;
use App\Models\Kategori;
use App\Support\SimpanMenu;
use Illuminate\Http\RedirectResponse;

/** Kategori dikelola dari halaman Menu (modal), jadi tidak punya halaman sendiri. */
class KategoriController extends Controller
{
    public function store(SimpanKategoriRequest $request): RedirectResponse
    {
        $kategori = Kategori::create(['nama' => $request->validated('nama'), 'urutan' => (int) ($request->validated('urutan') ?? 0)]);

        return $this->kembali()->with('success', "Kategori \"{$kategori->nama}\" ditambahkan.");
    }

    public function update(SimpanKategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update(['nama' => $request->validated('nama'), 'urutan' => (int) ($request->validated('urutan') ?? 0)]);

        return $this->kembali()->with('success', "Kategori \"{$kategori->nama}\" diperbarui.");
    }

    public function destroy(Kategori $kategori, SimpanMenu $simpan): RedirectResponse
    {
        $jumlah = $simpan->hapusKategori($kategori);

        if ($jumlah !== null) {
            return $this->kembali()->with('error', "Kategori \"{$kategori->nama}\" tidak bisa dihapus karena masih punya {$jumlah} menu (termasuk yang sudah dihapus). Pindahkan atau hapus menunya dulu.");
        }

        return $this->kembali()->with('success', "Kategori \"{$kategori->nama}\" dihapus.");
    }

    private function kembali(): RedirectResponse
    {
        return redirect()->to(route('admin.menu.index').'#kategori');
    }
}
