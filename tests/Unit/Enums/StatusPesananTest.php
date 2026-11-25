<?php

namespace Tests\Unit\Enums;

use App\Enums\StatusPesanan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StatusPesananTest extends TestCase
{
    /** Satu-satunya transisi yang sah (sumber kebenaran: docs/ALUR-STATUS.md). */
    public static function transisiSah(): array
    {
        return [
            'verifikasi diterima admin' => [StatusPesanan::MenungguVerifikasi, StatusPesanan::MenungguPembayaran],
            'verifikasi ditolak admin' => [StatusPesanan::MenungguVerifikasi, StatusPesanan::Ditolak],
            'dibatalkan saat menunggu verifikasi' => [StatusPesanan::MenungguVerifikasi, StatusPesanan::Dibatalkan],
            'bukti pembayaran diunggah' => [StatusPesanan::MenungguPembayaran, StatusPesanan::MenungguKonfirmasiPembayaran],
            'dibatalkan saat menunggu pembayaran' => [StatusPesanan::MenungguPembayaran, StatusPesanan::Dibatalkan],
            'pembayaran diterima' => [StatusPesanan::MenungguKonfirmasiPembayaran, StatusPesanan::Diproses],
            'pembayaran ditolak, upload ulang' => [StatusPesanan::MenungguKonfirmasiPembayaran, StatusPesanan::MenungguPembayaran],
            'pesanan selesai' => [StatusPesanan::Diproses, StatusPesanan::Selesai],
        ];
    }

    #[DataProvider('transisiSah')]
    public function test_transisi_sah_diizinkan(StatusPesanan $asal, StatusPesanan $tujuan): void
    {
        $this->assertTrue($asal->bisaBerubahKe($tujuan));
    }

    public static function transisiTidakSah(): array
    {
        return [
            'melompati pembayaran' => [StatusPesanan::MenungguVerifikasi, StatusPesanan::Diproses],
            'langsung selesai' => [StatusPesanan::MenungguVerifikasi, StatusPesanan::Selesai],
            'mundur ke verifikasi' => [StatusPesanan::MenungguPembayaran, StatusPesanan::MenungguVerifikasi],
            'melompati konfirmasi pembayaran' => [StatusPesanan::MenungguPembayaran, StatusPesanan::Diproses],
            'dibatalkan setelah bayar' => [StatusPesanan::MenungguKonfirmasiPembayaran, StatusPesanan::Dibatalkan],
            'konfirmasi pembayaran langsung selesai' => [StatusPesanan::MenungguKonfirmasiPembayaran, StatusPesanan::Selesai],
            'pesanan diproses dibatalkan' => [StatusPesanan::Diproses, StatusPesanan::Dibatalkan],
            'pesanan diproses mundur' => [StatusPesanan::Diproses, StatusPesanan::MenungguPembayaran],
            'pesanan selesai dibuka lagi' => [StatusPesanan::Selesai, StatusPesanan::Diproses],
            'pesanan ditolak dihidupkan lagi' => [StatusPesanan::Ditolak, StatusPesanan::MenungguPembayaran],
            'pesanan dibatalkan dihidupkan lagi' => [StatusPesanan::Dibatalkan, StatusPesanan::MenungguVerifikasi],
            'ke status yang sama' => [StatusPesanan::Diproses, StatusPesanan::Diproses],
        ];
    }

    #[DataProvider('transisiTidakSah')]
    public function test_transisi_tidak_sah_ditolak(StatusPesanan $asal, StatusPesanan $tujuan): void
    {
        $this->assertFalse($asal->bisaBerubahKe($tujuan));
    }

    public function test_seluruh_matriks_transisi_hanya_berisi_delapan_transisi_sah(): void
    {
        $sah = 0;

        foreach (StatusPesanan::cases() as $asal) {
            foreach (StatusPesanan::cases() as $tujuan) {
                if ($asal->bisaBerubahKe($tujuan)) {
                    $sah++;
                }
            }
        }

        // 7 status x 7 tujuan = 49 pasangan; hanya 8 yang sah, sisanya harus ditolak.
        $this->assertSame(8, $sah);
        $this->assertCount(8, self::transisiSah());
    }

    public function test_status_final(): void
    {
        $this->assertTrue(StatusPesanan::Ditolak->isFinal());
        $this->assertTrue(StatusPesanan::Selesai->isFinal());
        $this->assertTrue(StatusPesanan::Dibatalkan->isFinal());

        $this->assertFalse(StatusPesanan::MenungguVerifikasi->isFinal());
        $this->assertFalse(StatusPesanan::MenungguPembayaran->isFinal());
        $this->assertFalse(StatusPesanan::MenungguKonfirmasiPembayaran->isFinal());
        $this->assertFalse(StatusPesanan::Diproses->isFinal());
    }

    public function test_status_final_tidak_bisa_berubah_ke_status_apa_pun(): void
    {
        foreach (StatusPesanan::cases() as $asal) {
            if (! $asal->isFinal()) {
                continue;
            }

            foreach (StatusPesanan::cases() as $tujuan) {
                $this->assertFalse($asal->bisaBerubahKe($tujuan), "{$asal->value} tidak boleh berubah ke {$tujuan->value}");
            }
        }
    }

    public function test_label_bahasa_indonesia(): void
    {
        $this->assertSame('Menunggu verifikasi', StatusPesanan::MenungguVerifikasi->label());
        $this->assertSame('Ditolak', StatusPesanan::Ditolak->label());
        $this->assertSame('Menunggu pembayaran', StatusPesanan::MenungguPembayaran->label());
        $this->assertSame('Menunggu konfirmasi pembayaran', StatusPesanan::MenungguKonfirmasiPembayaran->label());
        $this->assertSame('Diproses', StatusPesanan::Diproses->label());
        $this->assertSame('Selesai', StatusPesanan::Selesai->label());
        $this->assertSame('Dibatalkan', StatusPesanan::Dibatalkan->label());
    }

    public function test_nilai_string_yang_disimpan_di_database(): void
    {
        $this->assertSame('menunggu_verifikasi', StatusPesanan::MenungguVerifikasi->value);
        $this->assertSame('menunggu_konfirmasi_pembayaran', StatusPesanan::MenungguKonfirmasiPembayaran->value);
        $this->assertSame(StatusPesanan::Diproses, StatusPesanan::from('diproses'));
        $this->assertNull(StatusPesanan::tryFrom('tidak_ada'));
    }

    public function test_hanya_dua_status_yang_bisa_dibatalkan_pelanggan(): void
    {
        $bisa = array_filter(StatusPesanan::cases(), fn (StatusPesanan $s) => $s->bisaDibatalkan());

        $this->assertEqualsCanonicalizing(
            [StatusPesanan::MenungguVerifikasi, StatusPesanan::MenungguPembayaran],
            array_values($bisa),
        );
    }

    public function test_setiap_status_masuk_tepat_satu_kelompok_tab(): void
    {
        $semua = [];

        foreach (['aktif', 'selesai', 'ditolak'] as $kelompok) {
            $semua = array_merge($semua, StatusPesanan::nilaiKelompok($kelompok));
        }

        $this->assertCount(count(StatusPesanan::cases()), $semua);
        $this->assertCount(count($semua), array_unique($semua));
        $this->assertSame(['selesai'], StatusPesanan::nilaiKelompok('selesai'));
        $this->assertEqualsCanonicalizing(['ditolak', 'dibatalkan'], StatusPesanan::nilaiKelompok('ditolak'));
    }
}
