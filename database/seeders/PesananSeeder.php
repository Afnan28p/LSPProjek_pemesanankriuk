<?php

namespace Database\Seeders;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Delapan pesanan milik budi@kriuk.test yang mencakup semua status.
 * Waktu dibekukan dengan Carbon::setTestNow() per pesanan, sehingga kode pesanan (KRK-YYMMDD-XXXX)
 * dan created_at sama-sama mengikuti tanggal pesanan, bukan tanggal seeding.
 */
class PesananSeeder extends Seeder
{
    public function run(): void
    {
        if (Pesanan::exists()) {
            $this->command?->info('Pesanan contoh sudah ada, dilewati.');

            return;
        }

        $admin = User::where('email', 'admin@kriuk.test')->firstOrFail();
        $budi = User::where('email', 'budi@kriuk.test')->firstOrFail();
        $menu = Menu::all()->keyBy('slug');

        try {
            // Dari yang paling lama ke yang terbaru, supaya nomor urut kode per hari berurutan.
            foreach ($this->contoh() as $contoh) {
                $this->buat($contoh, $admin, $budi, $menu);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    private function buat(array $c, User $admin, User $budi, $menu): void
    {
        Carbon::setTestNow($c['waktu']);

        $item = array_map(fn (array $i) => [$menu[$i[0]], $i[1]], $c['item']);
        $diverifikasi = ! in_array($c['status'], [StatusPesanan::MenungguVerifikasi, StatusPesanan::Dibatalkan], true);

        $pesanan = Pesanan::factory()
            ->for($budi, 'user')
            ->status($c['status'])
            ->denganDetail($item)
            ->create([
                'tipe_layanan' => $c['tipe'],
                'catatan' => $c['catatan'] ?? null,
                'alasan_penolakan' => $c['alasan'] ?? null,
                'diverifikasi_oleh' => $diverifikasi ? $admin->id : null,
                'diverifikasi_pada' => $diverifikasi ? $c['waktu']->copy()->addMinutes(10) : null,
            ]);

        foreach ($c['pembayaran'] ?? [] as $p) {
            $this->buatPembayaran($pesanan, $budi, $admin, $c['waktu'], $p);
        }
    }

    private function buatPembayaran(Pesanan $pesanan, User $pelanggan, User $admin, Carbon $waktuPesanan, array $p): void
    {
        $waktu = $waktuPesanan->copy()->addMinutes($p['menit']);
        Carbon::setTestNow($waktu);

        $jumlah = $pesanan->total + ($p['selisih'] ?? 0);
        $selesaiDiperiksa = $p['status'] !== StatusPembayaran::Menunggu;

        Pembayaran::factory()->for($pesanan, 'pesanan')->create([
            'metode' => $p['metode'],
            'jumlah' => $jumlah,
            'nama_pengirim' => $pelanggan->name,
            'bukti' => $this->buatBukti($pesanan->kode, $pelanggan->name, $jumlah),
            'status' => $p['status'],
            'catatan_admin' => $p['catatan_admin'] ?? null,
            'diverifikasi_oleh' => $selesaiDiperiksa ? $admin->id : null,
            'diverifikasi_pada' => $selesaiDiperiksa ? $waktu->copy()->addMinutes(15) : null,
        ]);
    }

    /**
     * Bukti pembayaran contoh berupa gambar JPG yang dibuat dengan GD dan disimpan di disk private
     * (storage/app/private/bukti-pembayaran), seperti file unggahan sungguhan: tidak bisa diakses lewat URL publik.
     */
    private function buatBukti(string $kode, string $nama, int $jumlah): string
    {
        $gambar = imagecreatetruecolor(520, 300);
        $putih = imagecolorallocate($gambar, 250, 250, 250);
        $gelap = imagecolorallocate($gambar, 24, 24, 27);
        $abu = imagecolorallocate($gambar, 113, 113, 122);

        imagefilledrectangle($gambar, 0, 0, 519, 299, $putih);
        imagerectangle($gambar, 10, 10, 509, 289, $abu);

        $baris = [
            [5, 'BUKTI PEMBAYARAN (CONTOH)', $gelap, 40],
            [4, 'Data uji untuk demo aplikasi Kriyuk', $abu, 75],
            [4, "Kode pesanan : {$kode}", $gelap, 130],
            [4, "Pengirim     : {$nama}", $gelap, 160],
            [4, 'Jumlah       : '.rupiah($jumlah), $gelap, 190],
            [4, 'Status       : BERHASIL', $gelap, 220],
        ];

        foreach ($baris as [$font, $teks, $warna, $y]) {
            imagestring($gambar, $font, 30, $y, $teks, $warna);
        }

        ob_start();
        imagejpeg($gambar, null, 85);
        $isi = ob_get_clean();

        $path = 'bukti-pembayaran/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $isi);

        return $path;
    }

    private function contoh(): array
    {
        $sekarang = now();

        return [
            [
                'waktu' => $sekarang->copy()->subDays(6)->setTime(12, 15),
                'status' => StatusPesanan::Selesai,
                'tipe' => TipeLayanan::DineIn,
                'item' => [['paket-kriyuk-hemat-1-nasi-ayam-es-teh', 2], ['es-teh-manis', 1]],
                'pembayaran' => [['metode' => MetodePembayaran::Qris, 'status' => StatusPembayaran::Diterima, 'menit' => 5]],
            ],
            [
                'waktu' => $sekarang->copy()->subDays(4)->setTime(18, 40),
                'status' => StatusPesanan::Selesai,
                'tipe' => TipeLayanan::TakeAway,
                'catatan' => 'Dibungkus terpisah antara burger dan minuman.',
                'item' => [['kriyuk-burger-pedas', 2], ['es-kopi-susu-gula-aren', 2]],
                'pembayaran' => [['metode' => MetodePembayaran::TransferBank, 'status' => StatusPembayaran::Diterima, 'menit' => 8]],
            ],
            [
                'waktu' => $sekarang->copy()->subDays(3)->setTime(19, 5),
                'status' => StatusPesanan::Dibatalkan,
                'tipe' => TipeLayanan::DineIn,
                'item' => [['ayam-kriyuk-original-2-pcs', 1]],
            ],
            [
                'waktu' => $sekarang->copy()->subDays(2)->setTime(13, 20),
                'status' => StatusPesanan::Ditolak,
                'tipe' => TipeLayanan::TakeAway,
                'alasan' => 'Rice Bowl Ayam Saus Lada Hitam sedang habis. Silakan pesan menu lain.',
                'item' => [['rice-bowl-ayam-saus-lada-hitam', 1], ['es-lemon-tea', 1]],
            ],
            [
                'waktu' => $sekarang->copy()->subDay()->setTime(11, 30),
                'status' => StatusPesanan::Diproses,
                'tipe' => TipeLayanan::DineIn,
                'item' => [['paket-kriyuk-hemat-2-nasi-2-ayam-es-teh', 1], ['sundae-cokelat', 1]],
                'pembayaran' => [['metode' => MetodePembayaran::EWallet, 'status' => StatusPembayaran::Diterima, 'menit' => 6]],
            ],
            [
                // Pembayaran pertama ditolak karena kurang bayar, lalu pelanggan mengunggah ulang dan sedang menunggu verifikasi.
                'waktu' => $sekarang->copy()->subHours(3),
                'status' => StatusPesanan::MenungguKonfirmasiPembayaran,
                'tipe' => TipeLayanan::TakeAway,
                'item' => [['paket-burger-kriyuk-burger-kentang-es-teh', 1]],
                'pembayaran' => [
                    [
                        'metode' => MetodePembayaran::TransferBank,
                        'status' => StatusPembayaran::Ditolak,
                        'selisih' => -2000,
                        'menit' => 12,
                        'catatan_admin' => 'Jumlah transfer kurang Rp 2.000 dari total pesanan. Silakan transfer sesuai total lalu unggah bukti baru.',
                    ],
                    ['metode' => MetodePembayaran::TransferBank, 'status' => StatusPembayaran::Menunggu, 'menit' => 40],
                ],
            ],
            [
                'waktu' => $sekarang->copy()->subHour(),
                'status' => StatusPesanan::MenungguPembayaran,
                'tipe' => TipeLayanan::TakeAway,
                'item' => [['sayap-kriyuk-6-pcs', 1], ['es-teh-manis', 2]],
            ],
            [
                'waktu' => $sekarang->copy()->subMinutes(20),
                'status' => StatusPesanan::MenungguVerifikasi,
                'tipe' => TipeLayanan::DineIn,
                'catatan' => 'Tanpa sambal, ayam bagian paha.',
                'item' => [['paket-kriyuk-hemat-1-nasi-ayam-es-teh', 1], ['es-kopi-susu-gula-aren', 1]],
            ],
        ];
    }
}
