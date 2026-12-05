<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\StatusPesanan;
use App\Http\Controllers\Admin\VerifikasiPesananController;
use App\Http\Controllers\Controller;
use App\Http\Requests\TolakPesananRequest;
use App\Http\Resources\PesananResource;
use App\Models\Pesanan;
use App\Support\UbahStatusPesanan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Admin memverifikasi pesanan lewat API: daftar, detail, terima, tolak, tandai selesai. */
class PesananController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        // Nilai filter status sama dengan tab di halaman admin web.
        $tab = VerifikasiPesananController::tab();

        $request->validate([
            'status' => ['sometimes', Rule::in(array_keys($tab))],
            'q' => ['sometimes', 'string', 'max:100'],
            'dari' => ['sometimes', 'date_format:Y-m-d'],
            'sampai' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $status = $request->query('status', 'menunggu_verifikasi');

        $query = Pesanan::query()
            ->with(['user:id,name,email,no_hp', 'pembayaranTerbaru'])
            ->withSum('detail as jumlah_item', 'jumlah');

        if ($tab[$status][1] !== null) {
            $query->whereIn('status', array_map(fn (StatusPesanan $s) => $s->value, $tab[$status][1]));
        }

        if ($request->filled('q')) {
            $pola = '%'.addcslashes($request->query('q'), '%_\\').'%';
            $query->where(fn ($q) => $q->where('kode', 'like', $pola)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $pola)));
        }

        // Rentang (bukan whereDate) supaya indeks created_at bisa dipakai.
        if ($request->filled('dari')) {
            $query->where('created_at', '>=', $request->query('dari').' 00:00:00');
        }

        if ($request->filled('sampai')) {
            $query->where('created_at', '<', Carbon::parse($request->query('sampai'))->addDay()->startOfDay());
        }

        $status === 'menunggu_verifikasi' ? $query->orderBy('created_at')->orderBy('id') : $query->latest()->orderByDesc('id');

        return PesananResource::collection($query->paginate(self::PER_HALAMAN)->withQueryString());
    }

    public function show(Pesanan $pesanan): PesananResource
    {
        return new PesananResource($pesanan->load(['user', 'detail', 'pembayaranTerbaru']));
    }

    public function terima(Request $request, Pesanan $pesanan, UbahStatusPesanan $ubah): JsonResponse
    {
        return $this->hasil($pesanan, $ubah->terima($pesanan, $request->user()), "Pesanan {$pesanan->kode} diterima. Pelanggan bisa melanjutkan ke pembayaran.");
    }

    public function tolak(TolakPesananRequest $request, Pesanan $pesanan, UbahStatusPesanan $ubah): JsonResponse
    {
        return $this->hasil($pesanan, $ubah->tolak($pesanan, $request->user(), $request->validated('alasan')), "Pesanan {$pesanan->kode} ditolak.");
    }

    public function selesai(Pesanan $pesanan, UbahStatusPesanan $ubah): JsonResponse
    {
        return $this->hasil($pesanan, $ubah->selesaikan($pesanan), "Pesanan {$pesanan->kode} ditandai selesai.");
    }

    /** false dari UbahStatusPesanan berarti status sudah berubah (admin lain, atau transisi tidak sah): 409 Conflict. */
    private function hasil(Pesanan $pesanan, bool $berhasil, string $pesan): JsonResponse
    {
        abort_unless($berhasil, 409, 'Status pesanan ini sudah berubah ('.$pesanan->status->label().'), jadi aksi ini tidak bisa dilakukan.');

        return (new PesananResource($pesanan->load(['user', 'detail', 'pembayaranTerbaru'])))->additional(['message' => $pesan])->response();
    }
}
