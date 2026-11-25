<?php

namespace App\Http\Controllers;

use App\Enums\MetodePembayaran;
use App\Http\Requests\BayarRequest;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Support\BayarPesanan;
use App\Support\PembayaranException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Konfirmasi pembayaran oleh pelanggan, dan penyajian bukti pembayaran yang tersimpan di disk private. */
class PembayaranController extends Controller
{
    public function create(Pesanan $pesanan): View|RedirectResponse
    {
        Gate::authorize('bayar', $pesanan);

        if (! $pesanan->bisaDibayar()) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', 'Pesanan ini tidak sedang menunggu pembayaran ('.$pesanan->status->label().').');
        }

        return view('pembayaran.create', [
            'pesanan' => $pesanan->load('pembayaranTerbaru'),
            'metode' => MetodePembayaran::cases(),
            'tujuan' => config('pembayaran'),
        ]);
    }

    public function store(BayarRequest $request, Pesanan $pesanan, BayarPesanan $bayar): RedirectResponse
    {
        try {
            $bayar->jalankan(
                $pesanan,
                MetodePembayaran::from($request->validated('metode')),
                $request->validated('nama_pengirim'),
                (int) $request->validated('jumlah'),
                $request->file('bukti'),
            );
        } catch (PembayaranException $e) {
            return redirect()->route('pesanan.show', $pesanan)->with('error', $e->getMessage());
        }

        return redirect()->route('pesanan.show', $pesanan)
            ->with('success', 'Bukti pembayaran terkirim. Admin akan memeriksanya.');
    }

    /** Menampilkan file bukti. Tidak ada URL publik ke file: semua akses lewat sini dan lewat policy. */
    public function bukti(Pembayaran $pembayaran): StreamedResponse
    {
        $pembayaran->loadMissing('pesanan');

        Gate::authorize('lihatBukti', $pembayaran);

        abort_unless(Storage::disk('local')->exists($pembayaran->bukti), 404);

        return Storage::disk('local')->response($pembayaran->bukti, null, [
            // Cegah browser menebak jenis file dan jangan simpan di cache bersama (proxy).
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
        ]);
    }
}
