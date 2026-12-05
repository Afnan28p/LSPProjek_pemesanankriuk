<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

/**
 * Konfirmasi pembayaran lewat API. Aturan isian (metode, nama, jumlah = total, file bukti) sama persis dengan
 * BayarRequest; yang berbeda hanya jawaban bila status pesanan tidak mengizinkan: 409 JSON, bukan redirect ke halaman.
 */
class BayarApiRequest extends BayarRequest
{
    public function authorize(): bool
    {
        $pesanan = $this->route('pesanan');

        Gate::authorize('bayar', $pesanan);

        abort_unless($pesanan->bisaDibayar(), 409, 'Pesanan ini tidak sedang menunggu pembayaran ('.$pesanan->status->label().').');

        return true;
    }
}
