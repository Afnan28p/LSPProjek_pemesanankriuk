<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Kategori;
use App\Models\Menu;
use App\Support\SimpanMenu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin mengelola menu: daftar dengan filter, tambah, ubah, soft delete, pulihkan, dan toggle cepat. */
class MenuController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): View|RedirectResponse
    {
        $cari = trim((string) $request->query('q'));
        $terhapus = $request->query('status') === 'terhapus';
        $semuaKategori = Kategori::query()
            ->withCount(['menu', 'menu as menu_semua' => fn ($q) => $q->withTrashed()])
            ->orderBy('urutan')->orderBy('nama')->get();

        $idKategori = is_numeric($request->query('kategori')) ? (int) $request->query('kategori') : null;
        $idKategori = $semuaKategori->contains('id', $idKategori) ? $idKategori : null;

        $query = Menu::query()->with('kategori:id,nama');

        $terhapus ? $query->onlyTrashed() : null;

        if ($cari !== '') {
            // % dan _ dari pengunjung dianggap huruf biasa, bukan karakter pencarian SQL.
            $query->where('nama', 'like', '%'.addcslashes($cari, '%_\\').'%');
        }

        if ($idKategori) {
            $query->where('kategori_id', $idKategori);
        }

        $menu = $query->orderBy('nama')->paginate(self::PER_HALAMAN)->withQueryString();

        if ($menu->lastPage() >= 1 && $menu->currentPage() > $menu->lastPage()) {
            return redirect()->route('admin.menu.index', array_filter(['q' => $cari, 'kategori' => $idKategori, 'status' => $terhapus ? 'terhapus' : null, 'page' => $menu->lastPage()]));
        }

        return view('admin.menu.index', [
            'menu' => $menu, 'kategori' => $semuaKategori, 'cari' => $cari, 'idKategori' => $idKategori,
            'terhapus' => $terhapus,
            'jumlahTerhapus' => Menu::onlyTrashed()->count(),
            'jumlahAktif' => Menu::count(),
            'kategoriGagal' => session()->has('kategori_gagal') ? (int) session('kategori_gagal') : null,
        ]);
    }

    public function create(): View
    {
        return view('admin.menu.form', ['menu' => new Menu(['tersedia' => true]), 'kategori' => $this->kategori()]);
    }

    public function store(StoreMenuRequest $request, SimpanMenu $simpan): RedirectResponse
    {
        $menu = $simpan->buat($request->dataMenu(), $request->file('gambar'));

        return redirect()->route('admin.menu.index')->with('success', "Menu \"{$menu->nama}\" ditambahkan.");
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menu.form', ['menu' => $menu, 'kategori' => $this->kategori()]);
    }

    public function update(UpdateMenuRequest $request, Menu $menu, SimpanMenu $simpan): RedirectResponse
    {
        $simpan->ubah($menu, $request->dataMenu(), $request->file('gambar'), $request->boolean('hapus_gambar'));

        return redirect()->route('admin.menu.index')->with('success', "Menu \"{$menu->nama}\" diperbarui.");
    }

    /** Soft delete: menu hilang dari katalog tetapi bisa dipulihkan; riwayat pesanan aman karena snapshot di detail pesanan. */
    public function destroy(Request $request, Menu $menu, SimpanMenu $simpan): RedirectResponse
    {
        $simpan->hapus($menu);

        return redirect()->route('admin.menu.index', $request->only(['q', 'kategori']))
            ->with('success', "Menu \"{$menu->nama}\" dihapus. Menu bisa dipulihkan dari filter Terhapus.");
    }

    public function pulihkan(Request $request, Menu $menu, SimpanMenu $simpan): RedirectResponse
    {
        $simpan->pulihkan($menu);

        return redirect()->route('admin.menu.index', array_filter(['status' => 'terhapus'] + $request->only(['q', 'kategori'])))
            ->with('success', "Menu \"{$menu->nama}\" dipulihkan.");
    }

    /** Toggle cepat tersedia atau populer dari daftar (JavaScript, tanpa reload). Membalas keadaan terbaru kedua kolom. */
    public function toggle(Request $request, Menu $menu): JsonResponse
    {
        $data = $request->validate([
            'tersedia' => ['sometimes', 'boolean'],
            'populer' => ['sometimes', 'boolean'],
        ]);

        abort_if($data === [], 422, 'Tidak ada kolom yang diubah.');

        $menu->update($data);

        $pesan = match (true) {
            array_key_exists('tersedia', $data) => $menu->tersedia ? "{$menu->nama} ditandai tersedia." : "{$menu->nama} ditandai habis.",
            default => $menu->populer ? "{$menu->nama} ditandai populer." : "{$menu->nama} tidak lagi populer.",
        };

        return response()->json(['tersedia' => $menu->tersedia, 'populer' => $menu->populer, 'pesan' => $pesan]);
    }

    private function kategori()
    {
        return Kategori::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'nama']);
    }
}
