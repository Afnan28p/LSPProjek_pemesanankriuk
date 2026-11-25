<?php

namespace App\Queries;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Semua angka statistik dashboard admin, ditulis sebagai SQL mentah (unit kompetensi "Menggunakan SQL").
 *
 * Aturan yang dipegang di seluruh class ini:
 * - Setiap nilai dari luar (tanggal, status, role) masuk lewat parameter binding "?" pada DB::select(), tidak
 *   pernah disambung ke string SQL. Jadi aman dari SQL injection walau nilainya kelak berasal dari input.
 * - Fungsi yang dipakai (COUNT, SUM, DATE, JOIN, GROUP BY) tersedia di MySQL maupun SQLite (dipakai test).
 * - "Hari" mengikuti zona waktu aplikasi (Asia/Jakarta), karena kolom created_at disimpan dalam zona itu.
 */
class DashboardQuery
{
    /** Pesanan yang dihitung sebagai pendapatan: pembayarannya sudah diterima admin. */
    private const STATUS_PENDAPATAN = [StatusPesanan::Diproses, StatusPesanan::Selesai];

    /** Pesanan yang tidak dihitung sebagai penjualan menu. */
    private const STATUS_BATAL = [StatusPesanan::Ditolak, StatusPesanan::Dibatalkan];

    private readonly CarbonImmutable $sekarang;

    public function __construct(?CarbonImmutable $sekarang = null)
    {
        $this->sekarang = $sekarang ?? CarbonImmutable::now();
    }

    /**
     * Angka untuk kartu stat. Satu query dengan lima subquery skalar, jadi satu kali jalan ke database.
     *
     * @return array{pesanan_hari_ini: int, pendapatan_hari_ini: int, akun_menunggu: int, pesanan_menunggu: int, pembayaran_menunggu: int}
     */
    public function ringkasan(): array
    {
        // Hari ini sebagai rentang waktu [00.00 hari ini, 00.00 besok). Membandingkan kolom langsung (bukan DATE(created_at) = ?)
        // memungkinkan MySQL memakai indeks pesanan.created_at; membungkus kolom dengan fungsi memaksa pemindaian seluruh tabel.
        $awal = $this->sekarang->startOfDay()->toDateTimeString();
        $akhir = $this->sekarang->startOfDay()->addDay()->toDateTimeString();

        // Lima subquery skalar:
        // 1. COUNT(*) dengan rentang waktu: jumlah pesanan yang dibuat hari ini.
        // 2. SUM(total): rupiah pesanan diproses atau selesai hari ini; COALESCE agar hasilnya 0 (bukan NULL) bila kosong.
        // 3. COUNT(*) dengan dua syarat: pelanggan yang akunnya menunggu verifikasi.
        // 4. dan 5. COUNT(*) per status: pesanan menunggu verifikasi, pembayaran menunggu verifikasi.
        $baris = DB::select(
            'SELECT (SELECT COUNT(*) FROM pesanan WHERE created_at >= ? AND created_at < ?) AS pesanan_hari_ini,
                    (SELECT COALESCE(SUM(total), 0) FROM pesanan WHERE created_at >= ? AND created_at < ? AND status IN (?, ?)) AS pendapatan_hari_ini,
                    (SELECT COUNT(*) FROM users WHERE role = ? AND status_akun = ?) AS akun_menunggu,
                    (SELECT COUNT(*) FROM pesanan WHERE status = ?) AS pesanan_menunggu,
                    (SELECT COUNT(*) FROM pembayaran WHERE status = ?) AS pembayaran_menunggu',
            [
                $awal, $akhir,
                $awal, $akhir, ...$this->nilai(self::STATUS_PENDAPATAN),
                Role::Pelanggan->value, StatusAkun::Menunggu->value,
                StatusPesanan::MenungguVerifikasi->value,
                StatusPembayaran::Menunggu->value,
            ],
        )[0];

        return array_map('intval', (array) $baris);
    }

    /**
     * Jumlah item yang menunggu tindakan admin (badge sidebar dan polling). Tiga subquery COUNT(*).
     *
     * @return array{akun: int, pesanan: int, pembayaran: int}
     */
    public function menunggu(): array
    {
        $baris = DB::select(
            'SELECT (SELECT COUNT(*) FROM users WHERE role = ? AND status_akun = ?) AS akun,
                    (SELECT COUNT(*) FROM pesanan WHERE status = ?) AS pesanan,
                    (SELECT COUNT(*) FROM pembayaran WHERE status = ?) AS pembayaran',
            [
                Role::Pelanggan->value, StatusAkun::Menunggu->value,
                StatusPesanan::MenungguVerifikasi->value,
                StatusPembayaran::Menunggu->value,
            ],
        )[0];

        return array_map('intval', (array) $baris);
    }

    /**
     * Menu terlaris dalam 7 hari terakhir (hari ini dan 6 hari sebelumnya), tanpa pesanan yang ditolak atau dibatalkan.
     *
     * JOIN: detail_pesanan -> pesanan (untuk tanggal dan status), lalu LEFT JOIN menu -> kategori (untuk nama kategori;
     * LEFT agar baris tetap muncul bila menunya sudah dihapus). GROUP BY menu_id dengan SUM(jumlah) = porsi terjual dan
     * SUM(subtotal) = omzet menu. Nama diambil dari snapshot di detail_pesanan, MAX() hanya agar sah di GROUP BY.
     *
     * @return array<int, array{menu_id: int, nama: string, kategori: ?string, terjual: int, omzet: int}>
     */
    public function menuTerlaris(int $batas = 5): array
    {
        // Rentang [00.00 enam hari lalu, 00.00 besok): kolom dibandingkan langsung supaya indeks created_at bisa dipakai.
        $awal = $this->sekarang->subDays(6)->startOfDay()->toDateTimeString();
        $akhir = $this->sekarang->startOfDay()->addDay()->toDateTimeString();

        $baris = DB::select(
            'SELECT dp.menu_id AS menu_id,
                    MAX(dp.nama_menu) AS nama,
                    MAX(k.nama) AS kategori,
                    SUM(dp.jumlah) AS terjual,
                    SUM(dp.subtotal) AS omzet
             FROM detail_pesanan dp
             JOIN pesanan p ON p.id = dp.pesanan_id
             LEFT JOIN menu m ON m.id = dp.menu_id
             LEFT JOIN kategori k ON k.id = m.kategori_id
             WHERE p.created_at >= ? AND p.created_at < ?
               AND p.status NOT IN (?, ?)
             GROUP BY dp.menu_id
             ORDER BY terjual DESC, nama ASC
             LIMIT ?',
            [$awal, $akhir, ...$this->nilai(self::STATUS_BATAL), $batas],
        );

        return array_map(fn ($b) => [
            'menu_id' => (int) $b->menu_id,
            'nama' => (string) $b->nama,
            'kategori' => $b->kategori,
            'terjual' => (int) $b->terjual,
            'omzet' => (int) $b->omzet,
        ], $baris);
    }

    /**
     * Pendapatan per hari selama 7 hari terakhir, selalu tujuh entri berurutan dari yang terlama (hari tanpa
     * pendapatan bernilai 0). GROUP BY DATE(created_at) + SUM(total) untuk pesanan diproses atau selesai; hari yang
     * kosong ditambahkan di PHP karena SQL hanya mengembalikan hari yang punya data.
     *
     * @return array<int, array{tanggal: string, pendapatan: int, hari_ini: bool}>
     */
    public function pendapatanTujuhHari(): array
    {
        // Penyaringan memakai rentang (indeks bisa dipakai); DATE(created_at) hanya untuk mengelompokkan baris yang sudah tersaring.
        $awal = $this->sekarang->subDays(6)->startOfDay()->toDateTimeString();
        $akhir = $this->sekarang->startOfDay()->addDay()->toDateTimeString();

        $baris = DB::select(
            'SELECT DATE(created_at) AS tanggal, SUM(total) AS pendapatan
             FROM pesanan
             WHERE created_at >= ? AND created_at < ?
               AND status IN (?, ?)
             GROUP BY DATE(created_at)',
            [$awal, $akhir, ...$this->nilai(self::STATUS_PENDAPATAN)],
        );

        $perTanggal = [];
        foreach ($baris as $b) {
            $perTanggal[(string) $b->tanggal] = (int) $b->pendapatan;
        }

        $hasil = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = $this->sekarang->subDays($i)->toDateString();
            $hasil[] = ['tanggal' => $tanggal, 'pendapatan' => $perTanggal[$tanggal] ?? 0, 'hari_ini' => $i === 0];
        }

        return $hasil;
    }

    /**
     * @param  array<int, \BackedEnum>  $enum
     * @return array<int, string|int>
     */
    private function nilai(array $enum): array
    {
        return array_map(fn (\BackedEnum $e) => $e->value, $enum);
    }
}
