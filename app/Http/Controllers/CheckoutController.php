<?php

namespace App\Http\Controllers;

use App\Enums\TipeLayanan;
use App\Http\Requests\CheckoutRequest;
use App\Support\BuatPesanan;
use App\Support\CheckoutException;
use App\Support\Keranjang;
use App\Support\TokenCheckout;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Halaman checkout dan pembuatan pesanan. Rute ini ada di grup pelanggan (login, akun diterima, role pelanggan). */
class CheckoutController extends Controller
{
    public function show(Request $request, Keranjang $keranjang): View|RedirectResponse
    {
        if ($keranjang->kosong()) {
            return redirect()->route('keranjang')->with(
                'info',
                $keranjang->pesan() === [] ? 'Keranjangmu masih kosong. Pilih menu dulu sebelum checkout.' : implode(' ', $keranjang->pesan()),
            );
        }

        return view('checkout.index', [
            'ringkasan' => $keranjang->ringkasan(),
            'tipeLayanan' => TipeLayanan::cases(),
            'token' => TokenCheckout::terbitkan($request->session()),
        ]);
    }

    public function store(CheckoutRequest $request, Keranjang $keranjang, BuatPesanan $buatPesanan): RedirectResponse
    {
        // Token dipakai lebih dulu: kiriman kedua dari form yang sama berhenti di sini, sebelum menyentuh database.
        if (! TokenCheckout::pakai($request->session(), $request->validated('token'))) {
            return redirect()->route('checkout')->with(
                'warning',
                'Formulir ini sudah dikirim atau kedaluwarsa. Periksa kembali pesananmu sebelum mengirim.',
            );
        }

        try {
            $pesanan = $buatPesanan->jalankan(
                $request->user(),
                $keranjang,
                TipeLayanan::from($request->validated('tipe_layanan')),
                $request->validated('catatan'),
            );
        } catch (CheckoutException $e) {
            return redirect()->route('checkout')->with('error', $e->getMessage());
        }

        return redirect()->route('pesanan.show', $pesanan)
            ->with('success', "Pesanan {$pesanan->kode} terkirim, menunggu konfirmasi admin.");
    }
}
