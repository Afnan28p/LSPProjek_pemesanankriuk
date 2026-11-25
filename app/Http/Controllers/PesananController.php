<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class PesananController extends Controller
{
    /** Halaman sementara berisi ringkasan pesanan. Versi lengkap (daftar, status, pembayaran) dibuat di Langkah 23. */
    public function show(Pesanan $pesanan): View
    {
        Gate::authorize('view', $pesanan);

        return view('pesanan.show', ['pesanan' => $pesanan->load('detail')]);
    }
}
