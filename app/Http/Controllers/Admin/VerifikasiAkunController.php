<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Http\Requests\TolakAkunRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VerifikasiAkunController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request): View|RedirectResponse
    {
        $status = $this->status($request->query('status'));
        $cari = trim((string) $request->query('q'));

        $query = User::query()->pelanggan()->with('verifikator');

        if ($status !== 'semua') {
            $query->where('status_akun', $status);
        }

        if ($cari !== '') {
            // % dan _ dari pengunjung dianggap huruf biasa, bukan karakter pencarian SQL.
            $pola = '%'.addcslashes($cari, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $pola)->orWhere('email', 'like', $pola));
        }

        // Antrean verifikasi: yang paling lama menunggu di atas. Tab lain: yang terbaru di atas.
        $status === 'menunggu' ? $query->orderBy('created_at')->orderBy('id') : $query->latest()->orderByDesc('id');

        $akun = $query->paginate(self::PER_HALAMAN)->withQueryString();

        // Setelah memverifikasi item terakhir di halaman terakhir, halaman itu hilang: pindah ke halaman terakhir yang ada.
        if ($akun->lastPage() >= 1 && $akun->currentPage() > $akun->lastPage()) {
            return redirect()->route('admin.akun.index', array_filter(['status' => $status, 'q' => $cari, 'page' => $akun->lastPage()]));
        }

        $jumlah = User::query()->pelanggan()->toBase()
            ->selectRaw('status_akun, COUNT(*) AS total')->groupBy('status_akun')->pluck('total', 'status_akun');

        $hitung = [
            'menunggu' => (int) ($jumlah['menunggu'] ?? 0),
            'diterima' => (int) ($jumlah['diterima'] ?? 0),
            'ditolak' => (int) ($jumlah['ditolak'] ?? 0),
        ];
        $hitung['semua'] = array_sum($hitung);

        // Bila validasi alasan gagal, modal tolak untuk akun ini dibuka ulang (lihat TolakAkunRequest).
        $akunGagal = session('tolak_gagal') ? User::pelanggan()->find(session('tolak_gagal')) : null;

        return view('admin.akun.index', compact('akun', 'status', 'cari', 'hitung', 'akunGagal'));
    }

    public function terima(Request $request, User $user): RedirectResponse
    {
        return $this->verifikasi($request, $user, StatusAkun::Diterima, null);
    }

    public function tolak(TolakAkunRequest $request, User $user): RedirectResponse
    {
        return $this->verifikasi($request, $user, StatusAkun::Ditolak, $request->validated('alasan'));
    }

    private function verifikasi(Request $request, User $user, StatusAkun $hasil, ?string $catatan): RedirectResponse
    {
        // Akun admin tidak pernah masuk antrean verifikasi. Hanya bisa sampai di sini lewat permintaan buatan.
        abort_if($user->role === Role::Admin, 403, 'Akun admin tidak bisa diverifikasi.');

        $admin = $request->user();

        $diverifikasi = DB::transaction(function () use ($user, $hasil, $catatan, $admin) {
            // Dua admin bisa menekan tombol untuk akun yang sama hampir bersamaan. $user di atas dibaca SEBELUM
            // transaksi dan bisa sudah usang. lockForUpdate() mengunci baris ini sampai transaksi selesai (admin kedua
            // menunggu), lalu status dibaca ulang dari database: hanya yang pertama menemukan status "menunggu".
            $terkunci = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($terkunci->status_akun !== StatusAkun::Menunggu) {
                return null;
            }

            // Kolom verifikasi tidak ada di $fillable (mencegah mass assignment), jadi diisi dengan forceFill.
            $terkunci->forceFill([
                'status_akun' => $hasil,
                'catatan_verifikasi' => $catatan,
                'diverifikasi_oleh' => $admin->getKey(),
                'diverifikasi_pada' => now(),
            ])->save();

            return $terkunci;
        });

        // Kembali ke daftar dengan tab, pencarian, dan halaman yang sama seperti sebelum aksi.
        $kembali = redirect()->route('admin.akun.index', $request->only(['status', 'q', 'page']));

        if ($diverifikasi === null) {
            return $kembali->with('error', 'Akun ini sudah diverifikasi oleh admin lain.');
        }

        return $kembali->with('success', $hasil === StatusAkun::Diterima
            ? "Akun {$diverifikasi->name} diterima. Pelanggan sudah bisa masuk."
            : "Akun {$diverifikasi->name} ditolak.");
    }

    /** Nilai tab yang sah: menunggu (bawaan), diterima, ditolak, atau semua. Selain itu dianggap menunggu. */
    private function status(mixed $nilai): string
    {
        return in_array($nilai, ['menunggu', 'diterima', 'ditolak', 'semua'], true) ? $nilai : 'menunggu';
    }
}
