<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengumumanRequest;
use App\Http\Requests\UpdatePengumumanRequest;
use App\Http\Resources\PengumumanResource;
use App\Models\Pengumuman;
use App\Support\SimpanPengumuman;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Admin mengelola pengumuman lewat API (CRUD), termasuk draf. Validasi dan penyimpanan file sama dengan halaman admin
 * web (Form Request dan SimpanPengumuman yang sama). Kirim dengan multipart/form-data bila ada gambar atau video.
 */
class PengumumanController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['q' => ['sometimes', 'string', 'max:100']]);

        $query = Pengumuman::query()->with('penulis:id,name');

        if ($request->filled('q')) {
            $query->where('judul', 'like', '%'.addcslashes($request->query('q'), '%_\\').'%');
        }

        return PengumumanResource::collection($query->latest()->orderByDesc('id')->paginate(self::PER_HALAMAN)->withQueryString());
    }

    public function show(Pengumuman $pengumuman): PengumumanResource
    {
        return new PengumumanResource($pengumuman->load('penulis:id,name'));
    }

    public function store(StorePengumumanRequest $request, SimpanPengumuman $simpan): JsonResponse
    {
        $pengumuman = $simpan->buat($request->user(), $request->dataPengumuman(), $request->file('gambar'), $request->file('video'));

        return (new PengumumanResource($pengumuman->load('penulis:id,name')))
            ->additional(['message' => "Pengumuman \"{$pengumuman->judul}\" ditambahkan."])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePengumumanRequest $request, Pengumuman $pengumuman, SimpanPengumuman $simpan): JsonResponse
    {
        $simpan->ubah(
            $pengumuman, $request->dataPengumuman(), $request->file('gambar'), $request->file('video'),
            $request->boolean('hapus_gambar'), $request->boolean('hapus_video'),
        );

        return (new PengumumanResource($pengumuman->load('penulis:id,name')))
            ->additional(['message' => "Pengumuman \"{$pengumuman->judul}\" diperbarui."])
            ->response();
    }

    public function destroy(Pengumuman $pengumuman, SimpanPengumuman $simpan): JsonResponse
    {
        $simpan->hapus($pengumuman);

        return response()->json(['message' => "Pengumuman \"{$pengumuman->judul}\" dihapus."]);
    }
}
