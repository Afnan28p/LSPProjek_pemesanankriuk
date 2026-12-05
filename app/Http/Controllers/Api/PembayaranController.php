<?php

namespace App\Http\Controllers\Api;

use App\Enums\MetodePembayaran;
use App\Http\Controllers\Controller;
use App\Http\Requests\BayarApiRequest;
use App\Http\Resources\PembayaranResource;
use App\Models\Pesanan;
use App\Support\BayarPesanan;
use App\Support\PembayaranException;
use Illuminate\Http\JsonResponse;

/** Pelanggan mengirim konfirmasi pembayaran (multipart/form-data dengan file bukti). */
class PembayaranController extends Controller
{
    public function store(BayarApiRequest $request, Pesanan $pesanan, BayarPesanan $bayar): JsonResponse
    {
        try {
            $pembayaran = $bayar->jalankan(
                $pesanan,
                MetodePembayaran::from($request->validated('metode')),
                $request->validated('nama_pengirim'),
                (int) $request->validated('jumlah'),
                $request->file('bukti'),
            );
        } catch (PembayaranException $e) {
            // Status pesanan berubah di antara pemeriksaan awal dan transaksi (misalnya kiriman ganda).
            abort(409, $e->getMessage());
        }

        return (new PembayaranResource($pembayaran->load('pesanan')))
            ->additional(['message' => 'Bukti pembayaran terkirim. Admin akan memeriksanya.'])
            ->response()
            ->setStatusCode(201);
    }
}
