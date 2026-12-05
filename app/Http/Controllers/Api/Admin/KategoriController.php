<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKategoriRequest;
use App\Http\Resources\KategoriResource;
use App\Models\Kategori;
use App\Support\SimpanMenu;
use Illuminate\Http\JsonResponse;

/** Admin mengelola kategori menu lewat API. Kategori yang masih punya menu tidak bisa dihapus (409). */
class KategoriController extends Controller
{
    public function store(SimpanKategoriRequest $request): JsonResponse
    {
        $kategori = Kategori::create(['nama' => $request->validated('nama'), 'urutan' => (int) ($request->validated('urutan') ?? 0)]);

        return (new KategoriResource($kategori))
            ->additional(['message' => "Kategori \"{$kategori->nama}\" ditambahkan."])
            ->response()
            ->setStatusCode(201);
    }

    public function update(SimpanKategoriRequest $request, Kategori $kategori): JsonResponse
    {
        $kategori->update(['nama' => $request->validated('nama'), 'urutan' => (int) ($request->validated('urutan') ?? 0)]);

        return (new KategoriResource($kategori))->additional(['message' => "Kategori \"{$kategori->nama}\" diperbarui."])->response();
    }

    public function destroy(Kategori $kategori, SimpanMenu $simpan): JsonResponse
    {
        $jumlah = $simpan->hapusKategori($kategori);

        abort_if($jumlah !== null, 409, "Kategori \"{$kategori->nama}\" masih punya {$jumlah} menu (termasuk yang sudah dihapus). Pindahkan atau hapus menunya dulu.");

        return response()->json(['message' => "Kategori \"{$kategori->nama}\" dihapus."]);
    }
}
