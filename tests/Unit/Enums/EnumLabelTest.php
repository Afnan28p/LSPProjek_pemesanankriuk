<?php

namespace Tests\Unit\Enums;

use App\Enums\MetodePembayaran;
use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EnumLabelTest extends TestCase
{
    /** Nama tone yang dikenali komponen <x-badge>. */
    private const TONE_BADGE = ['neutral', 'success', 'warning', 'info', 'destructive', 'brand'];

    public static function semuaEnum(): array
    {
        return [
            'Role' => [Role::class],
            'StatusAkun' => [StatusAkun::class],
            'StatusPesanan' => [StatusPesanan::class],
            'StatusPembayaran' => [StatusPembayaran::class],
            'TipeLayanan' => [TipeLayanan::class],
            'MetodePembayaran' => [MetodePembayaran::class],
        ];
    }

    #[DataProvider('semuaEnum')]
    public function test_setiap_case_punya_label_dan_tone_yang_valid(string $enum): void
    {
        foreach ($enum::cases() as $case) {
            $this->assertNotSame('', $case->label(), "{$enum}::{$case->name} label kosong");
            $this->assertContains($case->tone(), self::TONE_BADGE, "{$enum}::{$case->name} tone tidak dikenal <x-badge>");
        }
    }

    public function test_role(): void
    {
        $this->assertSame(['admin', 'pelanggan'], array_column(Role::cases(), 'value'));
        $this->assertSame('Admin', Role::Admin->label());
        $this->assertSame('Pelanggan', Role::Pelanggan->label());
    }

    public function test_status_akun(): void
    {
        $this->assertSame(['menunggu', 'diterima', 'ditolak'], array_column(StatusAkun::cases(), 'value'));
        $this->assertSame('Menunggu verifikasi', StatusAkun::Menunggu->label());
        $this->assertSame('Diterima', StatusAkun::Diterima->label());
        $this->assertSame('Ditolak', StatusAkun::Ditolak->label());
        $this->assertSame('success', StatusAkun::Diterima->tone());
        $this->assertSame('destructive', StatusAkun::Ditolak->tone());
    }

    public function test_status_pembayaran(): void
    {
        $this->assertSame(['menunggu', 'diterima', 'ditolak'], array_column(StatusPembayaran::cases(), 'value'));
        $this->assertSame('Menunggu verifikasi', StatusPembayaran::Menunggu->label());
        $this->assertSame('Diterima', StatusPembayaran::Diterima->label());
        $this->assertSame('Ditolak', StatusPembayaran::Ditolak->label());
    }

    public function test_tipe_layanan(): void
    {
        $this->assertSame('dine_in', TipeLayanan::DineIn->value);
        $this->assertSame('take_away', TipeLayanan::TakeAway->value);
        $this->assertSame('Makan di tempat', TipeLayanan::DineIn->label());
        $this->assertSame('Bawa pulang', TipeLayanan::TakeAway->label());
    }

    public function test_metode_pembayaran(): void
    {
        $this->assertSame(['transfer_bank', 'qris', 'e_wallet'], array_column(MetodePembayaran::cases(), 'value'));
        $this->assertSame('Transfer bank', MetodePembayaran::TransferBank->label());
        $this->assertSame('QRIS', MetodePembayaran::Qris->label());
        $this->assertSame('E-wallet', MetodePembayaran::EWallet->label());
    }

    public function test_tone_status_pesanan_sesuai_arti(): void
    {
        $this->assertSame('success', StatusPesanan::Selesai->tone());
        $this->assertSame('destructive', StatusPesanan::Ditolak->tone());
        $this->assertSame('warning', StatusPesanan::MenungguVerifikasi->tone());
        $this->assertSame('neutral', StatusPesanan::Dibatalkan->tone());
    }
}
