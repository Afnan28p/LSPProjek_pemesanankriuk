<?php

namespace App\Http\Controllers;

use App\Http\Requests\TambahKeranjangRequest;
use App\Http\Requests\UbahKeranjangRequest;
use App\Support\AsalAman;
use App\Support\Keranjang;
use App\Support\KeranjangException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman keranjang dan tiga aksi: tambah, ubah jumlah, hapus.
 *
 * Setiap aksi melayani dua jenis klien: JavaScript (Alpine + fetch, membalas JSON berisi keranjang terbaru) dan
 * form biasa saat JavaScript mati (membalas redirect dengan toast).
 */
class KeranjangController extends Controller
{
    public function show(Keranjang $keranjang): View
    {
        return view('keranjang.index', ['ringkasan' => $keranjang->ringkasan()]);
    }

    public function tambah(TambahKeranjangRequest $request, Keranjang $keranjang): JsonResponse|RedirectResponse
    {
        return $this->jalankan($request, $keranjang, 'Ditambahkan ke keranjang.',
            fn () => $keranjang->tambah((int) $request->validated('menu_id'), (int) ($request->validated('jumlah') ?? 1)));
    }

    public function ubah(UbahKeranjangRequest $request, Keranjang $keranjang, int $menuId): JsonResponse|RedirectResponse
    {
        return $this->jalankan($request, $keranjang, 'Jumlah diperbarui.',
            fn () => $keranjang->ubah($menuId, (int) $request->validated('jumlah')));
    }

    public function hapus(Request $request, Keranjang $keranjang, int $menuId): JsonResponse|RedirectResponse
    {
        return $this->jalankan($request, $keranjang, 'Dihapus dari keranjang.', fn () => $keranjang->hapus($menuId));
    }

    private function jalankan(Request $request, Keranjang $keranjang, string $pesanBerhasil, callable $aksi): JsonResponse|RedirectResponse
    {
        try {
            $aksi();
        } catch (KeranjangException $e) {
            // 422: permintaannya dimengerti tetapi melanggar aturan (menu habis, melewati batas). Keranjang terbaru ikut
            // dikirim supaya tampilan di browser langsung sinkron dengan kenyataan di server.
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage(), 'keranjang' => $keranjang->ringkasan()], 422);
            }

            return $this->kembali($request)->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesanBerhasil, 'keranjang' => $keranjang->ringkasan()]);
        }

        return $this->kembali($request)->with('success', $pesanBerhasil);
    }

    /** Kembali ke halaman asal (menu, keranjang, dst.); bila tidak ada, ke halaman keranjang. */
    private function kembali(Request $request): RedirectResponse
    {
        // AsalAman: Referer hanya dipakai bila masih di situs ini (mencegah pengalihan terbuka).
        return redirect()->to(AsalAman::url($request, route('keranjang')));
    }
}
