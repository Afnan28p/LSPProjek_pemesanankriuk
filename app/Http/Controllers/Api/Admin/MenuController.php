<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Support\SimpanMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admin mengelola menu lewat API: daftar (termasuk yang terhapus), tambah, ubah, hapus (soft delete), pulihkan, dan
 * ubah cepat tersedia/populer. Validasi dan penyimpanan gambar sama dengan halaman admin web.
 */
class MenuController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'kategori_id' => ['sometimes', 'integer'],
            'terhapus' => ['sometimes', 'boolean'],
        ]);

        $query = Menu::query()->with('kategori:id,nama,slug');

        if ($request->boolean('terhapus')) {
            $query->onlyTrashed();
        }

        if ($request->filled('q')) {
            $query->where('nama', 'like', '%'.addcslashes($request->query('q'), '%_\\').'%');
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', (int) $request->query('kategori_id'));
        }

        return MenuResource::collection($query->orderBy('nama')->paginate(self::PER_HALAMAN)->withQueryString());
    }

    public function store(StoreMenuRequest $request, SimpanMenu $simpan): JsonResponse
    {
        $menu = $simpan->buat($request->dataMenu(), $request->file('gambar'));

        return (new MenuResource($menu->load('kategori')))
            ->additional(['message' => "Menu \"{$menu->nama}\" ditambahkan."])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateMenuRequest $request, Menu $menu, SimpanMenu $simpan): JsonResponse
    {
        $simpan->ubah($menu, $request->dataMenu(), $request->file('gambar'), $request->boolean('hapus_gambar'));

        return (new MenuResource($menu->load('kategori')))->additional(['message' => "Menu \"{$menu->nama}\" diperbarui."])->response();
    }

    /** Soft delete: menu hilang dari katalog tetapi bisa dipulihkan; riwayat pesanan aman karena snapshot di detail pesanan. */
    public function destroy(Menu $menu, SimpanMenu $simpan): JsonResponse
    {
        $simpan->hapus($menu);

        return response()->json(['message' => "Menu \"{$menu->nama}\" dihapus. Bisa dipulihkan lewat POST /api/admin/menu/{$menu->id}/pulihkan."]);
    }

    public function pulihkan(Menu $menu, SimpanMenu $simpan): JsonResponse
    {
        $simpan->pulihkan($menu);

        return (new MenuResource($menu->load('kategori')))->additional(['message' => "Menu \"{$menu->nama}\" dipulihkan."])->response();
    }

    /** Ubah cepat kolom tersedia dan/atau populer tanpa mengirim seluruh data menu. */
    public function status(Request $request, Menu $menu): JsonResponse
    {
        $data = $request->validate([
            'tersedia' => ['sometimes', 'boolean'],
            'populer' => ['sometimes', 'boolean'],
        ]);

        abort_if($data === [], 422, 'Kirim minimal satu kolom: tersedia atau populer.');

        $menu->update($data);

        return (new MenuResource($menu->load('kategori')))->additional(['message' => "Menu \"{$menu->nama}\" diperbarui."])->response();
    }
}
