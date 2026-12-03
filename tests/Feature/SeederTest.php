<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->seed();
    }

    public function test_jumlah_baris_tiap_tabel(): void
    {
        $this->assertSame(4, User::count());
        $this->assertSame(6, Kategori::count());
        $this->assertSame(19, Menu::count());
        $this->assertSame(8, Pesanan::count());
        $this->assertSame(5, Pembayaran::count());
        $this->assertSame(14, Pengumuman::count());
    }

    public function test_akun_contoh_sesuai_spesifikasi(): void
    {
        $admin = User::where('email', 'admin@kriuk.test')->first();
        $budi = User::where('email', 'budi@kriuk.test')->first();
        $sari = User::where('email', 'sari@kriuk.test')->first();
        $andi = User::where('email', 'andi@kriuk.test')->first();

        $this->assertSame('Admin Kriyuk', $admin->name);
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(StatusAkun::Diterima, $admin->status_akun);
        $this->assertTrue(Hash::check('password', $admin->password));

        $this->assertSame(StatusAkun::Diterima, $budi->status_akun);
        $this->assertSame(StatusAkun::Menunggu, $sari->status_akun);
        $this->assertSame(StatusAkun::Ditolak, $andi->status_akun);
        $this->assertNotEmpty($andi->catatan_verifikasi);

        foreach ([$budi, $sari, $andi] as $pelanggan) {
            $this->assertSame(Role::Pelanggan, $pelanggan->role);
            $this->assertTrue(Hash::check('password', $pelanggan->password));
        }
    }

    public function test_menu_memenuhi_ketentuan_data_contoh(): void
    {
        $harga = Menu::pluck('harga');

        $this->assertGreaterThanOrEqual(10000, $harga->min());
        $this->assertLessThanOrEqual(65000, $harga->max());
        $this->assertSame(2, Menu::where('tersedia', false)->count());
        $this->assertGreaterThanOrEqual(3, Menu::where('populer', true)->count());
        $this->assertSame(6, Menu::distinct('kategori_id')->count('kategori_id'));
        $this->assertSame('menu/kriyuk-burger-pedas.jpg', Menu::where('nama', 'Kriyuk Burger Pedas')->value('gambar'));
    }

    public function test_tidak_ada_teks_lorem_ipsum(): void
    {
        $teks = Menu::pluck('deskripsi')
            ->merge(Pengumuman::pluck('isi'))
            ->merge(Pengumuman::pluck('ringkasan'))
            ->merge(Kategori::pluck('nama'))
            ->implode(' ');

        foreach (['lorem', 'ipsum', 'dolor', 'voluptas', 'quia'] as $kata) {
            $this->assertStringNotContainsStringIgnoringCase($kata, $teks);
        }
    }

    public function test_total_setiap_pesanan_sama_dengan_jumlah_subtotal_detailnya(): void
    {
        $pesanan = Pesanan::with('detail')->get();

        $this->assertCount(8, $pesanan);

        foreach ($pesanan as $p) {
            $this->assertGreaterThan(0, $p->detail->count(), "{$p->kode} tidak punya detail");
            $this->assertSame($p->detail->sum('subtotal'), $p->total, "Total {$p->kode} tidak sama dengan jumlah subtotal");
        }
    }

    public function test_subtotal_detail_sama_dengan_harga_kali_jumlah(): void
    {
        DetailPesanan::all()->each(function (DetailPesanan $d) {
            $this->assertSame($d->harga * $d->jumlah, $d->subtotal);
        });
    }

    public function test_pesanan_mencakup_semua_status(): void
    {
        $status = Pesanan::pluck('status')->map->value->unique()->sort()->values()->all();
        $semua = collect(StatusPesanan::cases())->map->value->sort()->values()->all();

        $this->assertSame($semua, $status);
    }

    public function test_kode_pesanan_mengikuti_tanggal_pesanan_dan_unik(): void
    {
        foreach (Pesanan::all() as $p) {
            $this->assertSame('KRK-'.$p->created_at->format('ymd').'-', substr($p->kode, 0, 11), "Kode {$p->kode} tidak sesuai tanggal {$p->created_at}");
        }

        $this->assertSame(8, Pesanan::distinct('kode')->count('kode'));
    }

    public function test_ada_pembayaran_menunggu_verifikasi_dengan_bukti_di_disk_private(): void
    {
        $menunggu = Pembayaran::where('status', StatusPembayaran::Menunggu)->get();

        $this->assertCount(1, $menunggu);

        $bukti = $menunggu->first()->bukti;
        $this->assertStringStartsWith('bukti-pembayaran/', $bukti);
        Storage::disk('local')->assertExists($bukti);
        Storage::disk('public')->assertMissing($bukti);

        // File benar-benar gambar JPEG yang bisa dibaca.
        $info = getimagesizefromstring(Storage::disk('local')->get($bukti));
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
    }

    public function test_pembayaran_yang_ditolak_lalu_diunggah_ulang_memakai_pembayaran_terbaru(): void
    {
        $pesanan = Pesanan::with(['pembayaran', 'pembayaranTerbaru'])
            ->where('status', StatusPesanan::MenungguKonfirmasiPembayaran)->firstOrFail();

        $this->assertCount(2, $pesanan->pembayaran);
        $this->assertSame(StatusPembayaran::Menunggu, $pesanan->pembayaranTerbaru->status);
        $this->assertSame(StatusPembayaran::Ditolak, $pesanan->pembayaran->first()->status);
        $this->assertNotEmpty($pesanan->pembayaran->first()->catatan_admin);
    }

    public function test_pengumuman_dua_belas_terbit_dua_draf_dan_satu_memakai_youtube(): void
    {
        // 12 terbit (lebih dari 6 per halaman publik) dan 14 total (lebih dari 10 per halaman admin), agar paginasi terlihat.
        $this->assertSame(12, Pengumuman::terbit()->count());
        $this->assertSame(2, Pengumuman::whereNull('diterbitkan_pada')->count());

        $youtube = Pengumuman::whereNotNull('video_url')->get();
        $this->assertCount(1, $youtube);
        $this->assertSame('https://www.youtube-nocookie.com/embed/jNQXAC9IVRw', $youtube->first()->video_src);
    }

    public function test_file_daftar_foto_menu_dibuat(): void
    {
        Storage::disk('public')->assertExists('menu/DAFTAR-FOTO.txt');

        $isi = Storage::disk('public')->get('menu/DAFTAR-FOTO.txt');
        $this->assertStringContainsString('kriyuk-burger-pedas.jpg', $isi);
        $this->assertStringContainsString('paket-kriyuk-hemat-1-nasi-ayam-es-teh.jpg', $isi);
    }

    public function test_seeder_aman_dijalankan_berulang(): void
    {
        $this->seed();

        $this->assertSame(4, User::count());
        $this->assertSame(19, Menu::count());
        $this->assertSame(8, Pesanan::count());
        $this->assertSame(14, Pengumuman::count());
    }
}
