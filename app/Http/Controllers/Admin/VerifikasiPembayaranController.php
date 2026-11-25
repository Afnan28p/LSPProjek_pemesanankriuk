<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TolakPembayaranRequest;
use App\Models\Pembayaran;
use App\Support\VerifikasiPembayaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin memverifikasi bukti pembayaran: daftar per tab, detail dengan pratinjau bukti, terima, dan tolak. */
class VerifikasiPembayaranController extends Controller
{
    private const PER_HALAMAN = 10;

    private const TAB = ['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'];

    public function index(Request $request): View|RedirectResponse
    {
        $status = array_key_exists((string) $request->query('status'), self::TAB) ? $request->query('status') : 'menunggu';
        $cari = trim((string) $request->query('q'));

        $query = Pembayaran::query()
            ->with('pesanan.user:id,name')
            ->where('status', $status);

        if ($cari !== '') {
            // % dan _ dari pengunjung dianggap huruf biasa, bukan karakter pencarian SQL.
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            $query->where(fn ($q) => $q->where('nama_pengirim', 'like', $pola)
                ->orWhereHas('pesanan', fn ($p) => $p->where('kode', 'like', $pola)));
        }

        // Antrean: yang paling lama menunggu di atas. Tab lain: yang terbaru di atas.
        $status === 'menunggu' ? $query->orderBy('created_at')->orderBy('id') : $query->latest()->orderByDesc('id');

        $pembayaran = $query->paginate(self::PER_HALAMAN)->withQueryString();

        if ($pembayaran->lastPage() >= 1 && $pembayaran->currentPage() > $pembayaran->lastPage()) {
            return redirect()->route('admin.pembayaran.index', $this->filter($request, ['page' => $pembayaran->lastPage()]));
        }

        $perStatus = Pembayaran::query()->toBase()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $hitung = [];
        foreach (array_keys(self::TAB) as $kunci) {
            $hitung[$kunci] = (int) ($perStatus[$kunci] ?? 0);
        }

        $gagal = session('tolak_gagal') ? Pembayaran::query()->with('pesanan')->find(session('tolak_gagal')) : null;

        return view('admin.pembayaran.index', [
            'pembayaran' => $pembayaran, 'tabs' => self::TAB, 'status' => $status, 'cari' => $cari,
            'hitung' => $hitung, 'gagal' => $gagal,
        ]);
    }

    public function show(Pembayaran $pembayaran): View
    {
        return view('admin.pembayaran.show', [
            'pembayaran' => $pembayaran->load(['pesanan.user', 'pesanan.detail', 'verifikator']),
            'gagal' => session('tolak_gagal') === $pembayaran->getKey(),
        ]);
    }

    public function terima(Request $request, Pembayaran $pembayaran, VerifikasiPembayaran $verifikasi): RedirectResponse
    {
        $pembayaran->load('pesanan');

        return $this->hasil($request, $pembayaran, $verifikasi->terima($pembayaran, $request->user()),
            "Pembayaran pesanan {$pembayaran->pesanan->kode} diterima. Pesanan sekarang diproses.");
    }

    public function tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran, VerifikasiPembayaran $verifikasi): RedirectResponse
    {
        $pembayaran->load('pesanan');

        return $this->hasil($request, $pembayaran, $verifikasi->tolak($pembayaran, $request->user(), $request->validated('catatan')),
            "Pembayaran pesanan {$pembayaran->pesanan->kode} ditolak. Pelanggan diminta mengunggah ulang bukti.");
    }

    private function hasil(Request $request, Pembayaran $pembayaran, bool $berhasil, string $pesanSukses): RedirectResponse
    {
        $kembali = $request->input('ke') === 'detail'
            ? redirect()->route('admin.pembayaran.show', $pembayaran)
            : redirect()->route('admin.pembayaran.index', $this->filter($request));

        return $berhasil ? $kembali->with('success', $pesanSukses) : $kembali->with('error', 'Pembayaran ini sudah diverifikasi admin lain.');
    }

    private function filter(Request $request, array $tambahan = []): array
    {
        return array_filter($tambahan + $request->only(['status', 'q', 'page']), fn ($v) => $v !== null && $v !== '');
    }
}
