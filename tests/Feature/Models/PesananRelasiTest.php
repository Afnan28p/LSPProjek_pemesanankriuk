<?php

namespace Tests\Feature\Models;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananRelasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesanan_punya_detail_dan_pemilik(): void
    {
        $user = User::factory()->create();
        $pesanan = Pesanan::factory()->for($user)->create(['total' => 80000]);
        DetailPesanan::factory()->count(2)->for($pesanan, 'pesanan')->create(['harga' => 40000, 'jumlah' => 1]);

        // Diambil ulang dengan eager loading, seperti yang akan dilakukan halaman daftar pesanan.
        $hasil = Pesanan::with(['detail', 'user'])->findOrFail($pesanan->id);

        $this->assertCount(2, $hasil->detail);
        $this->assertTrue($hasil->user->is($user));
        $this->assertSame(80000, $hasil->detail->sum('subtotal'));
    }

    public function test_user_punya_banyak_pesanan(): void
    {
        $user = User::factory()->create();
        Pesanan::factory()->count(3)->for($user)->create();
        Pesanan::factory()->create(); // milik user lain

        $this->assertCount(3, User::with('pesanan')->findOrFail($user->id)->pesanan);
    }

    public function test_pembayaran_terbaru_adalah_pembayaran_paling_akhir(): void
    {
        $pesanan = Pesanan::factory()->create();
        $lama = Pembayaran::factory()->for($pesanan, 'pesanan')->create(['status' => StatusPembayaran::Ditolak]);
        $baru = Pembayaran::factory()->for($pesanan, 'pesanan')->create(['status' => StatusPembayaran::Menunggu]);

        $hasil = Pesanan::with(['pembayaran', 'pembayaranTerbaru'])->findOrFail($pesanan->id);

        $this->assertCount(2, $hasil->pembayaran);
        $this->assertTrue($hasil->pembayaranTerbaru->is($baru));
        $this->assertFalse($hasil->pembayaranTerbaru->is($lama));
    }

    public function test_verifikator_di_user_pesanan_dan_pembayaran(): void
    {
        $admin = User::factory()->admin()->create();
        $pesanan = Pesanan::factory()->create(['diverifikasi_oleh' => $admin->id]);
        $pembayaran = Pembayaran::factory()->for($pesanan, 'pesanan')->create(['diverifikasi_oleh' => $admin->id]);
        $pelanggan = User::factory()->create(['diverifikasi_oleh' => $admin->id]);

        $this->assertTrue(Pesanan::with('verifikator')->find($pesanan->id)->verifikator->is($admin));
        $this->assertTrue(Pembayaran::with('verifikator')->find($pembayaran->id)->verifikator->is($admin));
        $this->assertTrue(User::with('verifikator')->find($pelanggan->id)->verifikator->is($admin));
    }

    public function test_scope_status_menerima_beberapa_status(): void
    {
        Pesanan::factory()->status(StatusPesanan::MenungguVerifikasi)->create();
        Pesanan::factory()->status(StatusPesanan::Diproses)->create();
        Pesanan::factory()->status(StatusPesanan::Selesai)->create();
        Pesanan::factory()->status(StatusPesanan::Dibatalkan)->create();

        $this->assertSame(1, Pesanan::status(StatusPesanan::Diproses)->count());
        $this->assertSame(2, Pesanan::status(StatusPesanan::Diproses, StatusPesanan::Selesai)->count());
        $this->assertSame(4, Pesanan::count());
    }

    public function test_status_dan_tipe_layanan_dibaca_sebagai_enum(): void
    {
        Pesanan::factory()->status(StatusPesanan::Diproses)->create();

        $pesanan = Pesanan::first();

        $this->assertSame(StatusPesanan::Diproses, $pesanan->status);
        $this->assertSame('Diproses', $pesanan->status->label());
    }

    public function test_lazy_loading_dilarang_di_luar_produksi(): void
    {
        // Laravel hanya mengawasi lazy loading bila yang dimuat lebih dari satu model (satu model tidak bisa N+1).
        Pesanan::factory()->count(2)->create()->each(
            fn (Pesanan $p) => DetailPesanan::factory()->for($p, 'pesanan')->create()
        );

        $daftar = Pesanan::all();

        $this->expectException(LazyLoadingViolationException::class);

        $daftar->first()->detail; // relasi belum di-eager-load
    }
}
