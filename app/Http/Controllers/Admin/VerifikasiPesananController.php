<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusPesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\TolakPesananRequest;
use App\Models\Pesanan;
use App\Support\UbahStatusPesanan;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Admin memverifikasi pesanan: daftar dengan filter, detail, dan aksi terima, tolak, tandai selesai. */
class VerifikasiPesananController extends Controller
{
    private const PER_HALAMAN = 10;

    private const TAB_BAWAAN = 'menunggu_verifikasi';

    /** Tab di daftar: kunci (dipakai di URL, sama dengan nilai status bila satu status) => [label, status yang termasuk; null = semua]. */
    public static function tab(): array
    {
        return [
            'menunggu_verifikasi' => ['Menunggu verifikasi', [StatusPesanan::MenungguVerifikasi]],
            'menunggu_pembayaran' => ['Menunggu pembayaran', [StatusPesanan::MenungguPembayaran]],
            'menunggu_konfirmasi_pembayaran' => ['Konfirmasi pembayaran', [StatusPesanan::MenungguKonfirmasiPembayaran]],
            'diproses' => ['Diproses', [StatusPesanan::Diproses]],
            'selesai' => ['Selesai', [StatusPesanan::Selesai]],
            'ditolak' => ['Ditolak/Dibatalkan', [StatusPesanan::Ditolak, StatusPesanan::Dibatalkan]],
            'semua' => ['Semua', null],
        ];
    }

    public function index(Request $request): View|RedirectResponse
    {
        $semuaTab = self::tab();

        // Parameter dari URL tidak tepercaya: tab yang tidak dikenal menjadi tab bawaan, tanggal yang tidak valid diabaikan.
        $status = array_key_exists((string) $request->query('status'), $semuaTab) ? $request->query('status') : self::TAB_BAWAAN;
        $cari = trim((string) $request->query('q'));
        $dari = $this->tanggal($request->query('dari'));
        $sampai = $this->tanggal($request->query('sampai'));

        $query = Pesanan::query()
            ->with('user:id,name,email,no_hp')
            ->withSum('detail as jumlah_item', 'jumlah');

        if ($semuaTab[$status][1] !== null) {
            $query->whereIn('status', array_map(fn (StatusPesanan $s) => $s->value, $semuaTab[$status][1]));
        }

        if ($cari !== '') {
            // % dan _ dari pengunjung dianggap huruf biasa, bukan karakter pencarian SQL.
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            $query->where(fn ($q) => $q->where('kode', 'like', $pola)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $pola)));
        }

        if ($dari) {
            // Rentang (bukan whereDate): membandingkan kolom langsung agar indeks created_at bisa dipakai.
            $query->where('created_at', '>=', $dari.' 00:00:00');
        }

        if ($sampai) {
            $query->where('created_at', '<', Carbon::parse($sampai)->addDay()->startOfDay());
        }

        // Antrean verifikasi: yang paling lama menunggu di atas. Tab lain: yang terbaru di atas.
        $status === 'menunggu_verifikasi' ? $query->orderBy('created_at')->orderBy('id') : $query->latest()->orderByDesc('id');

        $pesanan = $query->paginate(self::PER_HALAMAN)->withQueryString();

        // Setelah memproses item terakhir di halaman terakhir, halaman itu hilang: pindah ke halaman terakhir yang ada.
        if ($pesanan->lastPage() >= 1 && $pesanan->currentPage() > $pesanan->lastPage()) {
            return redirect()->route('admin.pesanan.index', $this->filter($request, ['page' => $pesanan->lastPage()]));
        }

        // Jumlah per tab dalam satu query (tidak terpengaruh pencarian dan filter tanggal, supaya angkanya stabil).
        $perStatus = Pesanan::query()->toBase()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $hitung = [];
        foreach ($semuaTab as $kunci => [, $daftar]) {
            $hitung[$kunci] = $daftar === null
                ? (int) $perStatus->sum()
                : (int) collect($daftar)->sum(fn (StatusPesanan $s) => $perStatus[$s->value] ?? 0);
        }

        // Bila alasan tolak gagal divalidasi, modal tolak untuk pesanan ini dibuka ulang (lihat TolakPesananRequest).
        $pesananGagal = session('tolak_gagal') ? Pesanan::query()->find(session('tolak_gagal')) : null;

        return view('admin.pesanan.index', [
            'pesanan' => $pesanan,
            'tabs' => array_map(fn ($t) => $t[0], $semuaTab),
            'status' => $status,
            'cari' => $cari,
            'dari' => $dari,
            'sampai' => $sampai,
            'hitung' => $hitung,
            'pesananGagal' => $pesananGagal,
        ]);
    }

    public function show(Pesanan $pesanan): View
    {
        return view('admin.pesanan.show', [
            'pesanan' => $pesanan->load(['user', 'detail', 'pembayaranTerbaru', 'verifikator']),
            'pesananGagal' => session('tolak_gagal') === $pesanan->getKey(),
        ]);
    }

    public function terima(Request $request, Pesanan $pesanan, UbahStatusPesanan $ubah): RedirectResponse
    {
        $berhasil = $ubah->terima($pesanan, $request->user());

        return $this->hasil($request, $pesanan, $berhasil, "Pesanan {$pesanan->kode} diterima. Pelanggan bisa melanjutkan ke pembayaran.");
    }

    public function tolak(TolakPesananRequest $request, Pesanan $pesanan, UbahStatusPesanan $ubah): RedirectResponse
    {
        $berhasil = $ubah->tolak($pesanan, $request->user(), $request->validated('alasan'));

        return $this->hasil($request, $pesanan, $berhasil, "Pesanan {$pesanan->kode} ditolak.");
    }

    public function selesai(Request $request, Pesanan $pesanan, UbahStatusPesanan $ubah): RedirectResponse
    {
        $berhasil = $ubah->selesaikan($pesanan);

        return $this->hasil($request, $pesanan, $berhasil, "Pesanan {$pesanan->kode} ditandai selesai.");
    }

    /** Kembali ke daftar dengan tab, pencarian, tanggal, dan halaman yang sama (atau ke detail bila aksi dari detail), dengan toast hasil. */
    private function hasil(Request $request, Pesanan $pesanan, bool $berhasil, string $pesanSukses): RedirectResponse
    {
        $kembali = $request->input('ke') === 'detail'
            ? redirect()->route('admin.pesanan.show', $pesanan)
            : redirect()->route('admin.pesanan.index', $this->filter($request));

        return $berhasil
            ? $kembali->with('success', $pesanSukses)
            : $kembali->with('error', 'Pesanan ini sudah diproses admin lain.');
    }

    /** @param array<string, mixed> $tambahan */
    private function filter(Request $request, array $tambahan = []): array
    {
        return array_filter($tambahan + $request->only(['status', 'q', 'dari', 'sampai', 'page']), fn ($v) => $v !== null && $v !== '');
    }

    /** Tanggal Y-m-d yang sah, atau null. */
    private function tanggal(mixed $nilai): ?string
    {
        if (! is_string($nilai) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        // Carbon melempar exception untuk tanggal mustahil (misalnya bulan 13), jadi ditangkap dan dianggap tidak valid.
        try {
            $tanggal = Carbon::createFromFormat('!Y-m-d', $nilai);
        } catch (\Carbon\Exceptions\InvalidFormatException) {
            return null;
        }

        // 2026-02-31 "meluap" menjadi 3 Maret; bila hasil format berbeda dari masukan, tanggalnya tidak ada.
        return $tanggal->format('Y-m-d') === $nilai ? $nilai : null;
    }
}
