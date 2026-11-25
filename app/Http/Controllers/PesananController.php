<?php

namespace App\Http\Controllers;

use App\Enums\StatusPesanan;
use App\Models\Pesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** "Pesanan saya": daftar, detail, status untuk polling, dan pembatalan oleh pelanggan. */
class PesananController extends Controller
{
    private const PER_HALAMAN = 10;

    /** Tab di halaman daftar: kelompok status => label. */
    public const TAB = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak/Dibatalkan'];

    public function index(Request $request): View
    {
        $tab = array_key_exists((string) $request->query('tab'), self::TAB) ? $request->query('tab') : 'aktif';

        // Hanya pesanan milik pelanggan yang login. withSum: jumlah porsi tanpa memuat detail satu per satu (hindari N+1).
        $pesanan = Pesanan::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', StatusPesanan::nilaiKelompok($tab))
            ->withSum('detail as jumlah_item', 'jumlah')
            ->latest()->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        // Jumlah per tab dalam satu query.
        $perStatus = Pesanan::query()->where('user_id', $request->user()->id)->toBase()
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        $hitung = [];
        foreach (array_keys(self::TAB) as $kelompok) {
            $hitung[$kelompok] = (int) collect(StatusPesanan::nilaiKelompok($kelompok))->sum(fn ($s) => $perStatus[$s] ?? 0);
        }

        return view('pesanan.index', ['pesanan' => $pesanan, 'tab' => $tab, 'tabs' => self::TAB, 'hitung' => $hitung]);
    }

    public function show(Pesanan $pesanan): View
    {
        Gate::authorize('view', $pesanan);

        return view('pesanan.show', [
            'pesanan' => $pesanan->load(['detail', 'pembayaranTerbaru']),
        ]);
    }

    /**
     * Status terkini untuk polling dari halaman detail. Isi HTML (badge, timeline, pembayaran, tombol) hanya dikirim bila
     * "versi" dari browser berbeda dengan versi sekarang, jadi balasan polling biasa sangat kecil.
     */
    public function status(Request $request, Pesanan $pesanan): JsonResponse
    {
        Gate::authorize('view', $pesanan);

        $pesanan->load('pembayaranTerbaru');

        $versi = $pesanan->versiTampilan();
        $data = [
            'status' => $pesanan->status->value,
            'label' => $pesanan->status->label(),
            'pembayaran_label' => $pesanan->pembayaranTerbaru?->status->label(),
            'final' => $pesanan->status->isFinal(),
            'versi' => $versi,
        ];

        if ($request->query('versi') !== $versi) {
            $data['html'] = view('pesanan._status', ['pesanan' => $pesanan])->render();
        }

        return response()->json($data)->header('Cache-Control', 'no-store');
    }

    public function batal(Pesanan $pesanan): RedirectResponse
    {
        // Policy menjawab "siapa" (pemilik); batalkan() menjawab "kapan" (status masih mengizinkan).
        Gate::authorize('batal', $pesanan);

        if (! $pesanan->batalkan()) {
            return redirect()->route('pesanan.show', $pesanan)
                ->with('error', 'Pesanan ini sudah tidak bisa dibatalkan karena statusnya berubah ('.$pesanan->status->label().').');
        }

        return redirect()->route('pesanan.show', $pesanan)->with('success', "Pesanan {$pesanan->kode} dibatalkan.");
    }
}
