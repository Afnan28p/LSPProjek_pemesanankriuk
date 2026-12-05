<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TolakPembayaranRequest;
use App\Http\Resources\PembayaranResource;
use App\Models\Pembayaran;
use App\Support\VerifikasiPembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Admin memverifikasi bukti pembayaran lewat API. File bukti dibuka lewat bukti_url di setiap item. */
class PembayaranController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['sometimes', 'in:menunggu,diterima,ditolak'],
            'q' => ['sometimes', 'string', 'max:100'],
        ]);

        $status = $request->query('status', 'menunggu');
        $query = Pembayaran::query()->with('pesanan:id,kode,total')->where('status', $status);

        if ($request->filled('q')) {
            $pola = '%'.addcslashes($request->query('q'), '%_\\').'%';
            $query->where(fn ($q) => $q->where('nama_pengirim', 'like', $pola)
                ->orWhereHas('pesanan', fn ($p) => $p->where('kode', 'like', $pola)));
        }

        $status === 'menunggu' ? $query->orderBy('created_at')->orderBy('id') : $query->latest()->orderByDesc('id');

        return PembayaranResource::collection($query->paginate(self::PER_HALAMAN)->withQueryString());
    }

    public function show(Pembayaran $pembayaran): PembayaranResource
    {
        return new PembayaranResource($pembayaran->load('pesanan'));
    }

    public function terima(Request $request, Pembayaran $pembayaran, VerifikasiPembayaran $verifikasi): JsonResponse
    {
        return $this->hasil($pembayaran, $verifikasi->terima($pembayaran, $request->user()), 'Pembayaran diterima. Pesanan sekarang diproses.');
    }

    public function tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran, VerifikasiPembayaran $verifikasi): JsonResponse
    {
        return $this->hasil($pembayaran, $verifikasi->tolak($pembayaran, $request->user(), $request->validated('catatan')), 'Pembayaran ditolak. Pelanggan diminta mengunggah ulang bukti.');
    }

    private function hasil(Pembayaran $pembayaran, bool $berhasil, string $pesan): JsonResponse
    {
        abort_unless($berhasil, 409, 'Pembayaran ini sudah diverifikasi admin lain.');

        return (new PembayaranResource($pembayaran->load('pesanan')))->additional(['message' => $pesan])->response();
    }
}
