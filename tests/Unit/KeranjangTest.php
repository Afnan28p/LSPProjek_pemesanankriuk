<?php

namespace Tests\Unit;

use App\Models\Kategori;
use App\Models\Menu;
use App\Support\Keranjang;
use App\Support\KeranjangException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Kelas Keranjang diuji langsung dengan session buatan (tanpa HTTP). Tetap memakai TestCase Laravel + database
 * karena harga dan ketersediaan memang selalu dibaca dari tabel menu.
 */
class KeranjangTest extends TestCase
{
    use RefreshDatabase;

    private Store $session;

    private Keranjang $keranjang;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->session = new Store('uji', new ArraySessionHandler(120));
        $this->keranjang = new Keranjang($this->session);
        $this->kategori = Kategori::factory()->create();
    }

    private function menu(string $nama, int $harga, array $atribut = []): Menu
    {
        return Menu::factory()->for($this->kategori)->create($atribut + ['nama' => $nama, 'harga' => $harga]);
    }

    // ---- tambah --------------------------------------------------------------------------------

    public function test_tambah_menambah_satu_porsi_secara_bawaan_dan_menumpuk(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->keranjang->tambah($menu->id);
        $this->keranjang->tambah($menu->id);
        $this->keranjang->tambah($menu->id, 3);

        $this->assertSame(5, $this->keranjang->items()->first()->jumlah);
        $this->assertSame(5, $this->keranjang->jumlahItem());
    }

    public function test_tambah_melewati_batas_20_ditolak_dan_jumlah_tidak_berubah(): void
    {
        $menu = $this->menu('Es Teh', 10000);
        $this->keranjang->tambah($menu->id, 18);

        try {
            $this->keranjang->tambah($menu->id, 3);
            $this->fail('Seharusnya melempar KeranjangException');
        } catch (KeranjangException $e) {
            $this->assertSame('Maksimal 20 porsi untuk Es Teh.', $e->getMessage());
        }

        $this->assertSame(18, $this->keranjang->items()->first()->jumlah);

        $this->keranjang->tambah($menu->id, 2); // tepat 20 masih boleh
        $this->assertSame(20, $this->keranjang->jumlahItem());
    }

    public function test_tambah_jumlah_nol_atau_negatif_ditolak(): void
    {
        $menu = $this->menu('Es Teh', 10000);

        $this->expectException(KeranjangException::class);

        $this->keranjang->tambah($menu->id, 0);
    }

    public function test_menu_habis_tidak_bisa_ditambahkan(): void
    {
        $menu = $this->menu('Burger Habis', 25000, ['tersedia' => false]);

        $this->expectException(KeranjangException::class);
        $this->expectExceptionMessage('Burger Habis sedang habis.');

        $this->keranjang->tambah($menu->id);
    }

    public function test_menu_yang_tidak_ada_atau_sudah_dihapus_tidak_bisa_ditambahkan(): void
    {
        $dihapus = $this->menu('Menu Lama', 20000);
        $dihapus->delete();

        foreach ([999999, $dihapus->id] as $id) {
            try {
                $this->keranjang->tambah($id);
                $this->fail('Seharusnya melempar KeranjangException');
            } catch (KeranjangException $e) {
                $this->assertSame('Menu ini sudah tidak tersedia.', $e->getMessage());
            }
        }

        $this->assertTrue($this->keranjang->kosong());
    }

    // ---- ubah, hapus, kosongkan ----------------------------------------------------------------

    public function test_ubah_mengatur_jumlah_dan_menolak_di_luar_1_sampai_20(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->keranjang->tambah($menu->id);

        $this->keranjang->ubah($menu->id, 7);
        $this->assertSame(7, $this->keranjang->jumlahItem());

        foreach ([0, -1, 21] as $salah) {
            try {
                $this->keranjang->ubah($menu->id, $salah);
                $this->fail("Jumlah {$salah} seharusnya ditolak");
            } catch (KeranjangException $e) {
                $this->assertSame('Jumlah harus antara 1 dan 20.', $e->getMessage());
            }
        }

        $this->assertSame(7, $this->keranjang->jumlahItem());
    }

    public function test_ubah_menu_yang_tidak_ada_di_keranjang_ditolak(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->expectException(KeranjangException::class);
        $this->expectExceptionMessage('Menu ini tidak ada di keranjangmu.');

        $this->keranjang->ubah($menu->id, 2);
    }

    public function test_ubah_menu_yang_baru_habis_mengeluarkannya_dari_keranjang(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->keranjang->tambah($menu->id);
        $menu->update(['tersedia' => false]);

        try {
            $this->keranjang->ubah($menu->id, 3);
            $this->fail('Seharusnya melempar KeranjangException');
        } catch (KeranjangException $e) {
            $this->assertSame('Ayam Kriyuk sedang habis.', $e->getMessage());
        }

        $this->assertTrue($this->keranjang->kosong());
    }

    public function test_hapus_dan_kosongkan(): void
    {
        $a = $this->menu('A', 10000);
        $b = $this->menu('B', 20000);
        $this->keranjang->tambah($a->id);
        $this->keranjang->tambah($b->id, 2);

        $this->keranjang->hapus($a->id);
        $this->assertSame([$b->id], $this->keranjang->items()->map(fn ($x) => $x->menu->id)->all());

        $this->keranjang->hapus($a->id); // menghapus yang tidak ada tidak membuat error
        $this->keranjang->kosongkan();

        $this->assertTrue($this->keranjang->kosong());
        $this->assertSame(0, $this->keranjang->jumlahItem());
        $this->assertSame(0, $this->keranjang->total());
    }

    // ---- harga dan total selalu dari database --------------------------------------------------

    public function test_total_dihitung_dari_harga_di_database(): void
    {
        $a = $this->menu('Ayam Kriyuk', 28000);
        $b = $this->menu('Es Teh', 10000);

        $this->keranjang->tambah($a->id, 2);
        $this->keranjang->tambah($b->id, 3);

        $this->assertSame(2 * 28000 + 3 * 10000, $this->keranjang->total());
        $this->assertSame(5, $this->keranjang->jumlahItem());
    }

    public function test_session_hanya_menyimpan_id_dan_jumlah_bukan_harga(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->keranjang->tambah($menu->id, 2);

        // Yang tersimpan di session persis [id => jumlah]. Tidak ada nama atau harga yang bisa dimanipulasi.
        $this->assertSame([$menu->id => 2], $this->session->get('keranjang'));
        $this->assertStringNotContainsString('28000', json_encode($this->session->all()));
    }

    public function test_perubahan_harga_di_database_langsung_tercermin_di_total(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->keranjang->tambah($menu->id, 2);
        $this->assertSame(56000, $this->keranjang->total());

        $menu->update(['harga' => 30000]);

        // Objek baru dengan session yang sama (permintaan berikutnya) memakai harga terbaru.
        $this->assertSame(60000, (new Keranjang($this->session))->total());
    }

    public function test_data_session_yang_diubah_tidak_menghasilkan_jumlah_di_luar_batas(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->session->put('keranjang', [$menu->id => 9999]);

        $this->assertSame(20, $this->keranjang->jumlahItem());
        $this->assertSame(20 * 28000, $this->keranjang->total());
        $this->assertSame([$menu->id => 20], $this->session->get('keranjang'), 'session ikut dibersihkan');
    }

    public function test_data_session_rusak_diabaikan(): void
    {
        $this->session->put('keranjang', 'bukan-array');

        $this->assertTrue($this->keranjang->kosong());
    }

    // ---- sinkronisasi dengan database ----------------------------------------------------------

    public function test_menu_yang_menjadi_habis_dikeluarkan_dengan_pesan(): void
    {
        $a = $this->menu('Ayam Kriyuk', 28000);
        $b = $this->menu('Es Teh', 10000);
        $this->keranjang->tambah($a->id);
        $this->keranjang->tambah($b->id, 2);

        $b->update(['tersedia' => false]);
        $baru = new Keranjang($this->session);

        $this->assertSame(1, $baru->jumlahItem());
        $this->assertSame(28000, $baru->total());
        $this->assertSame(['Es Teh sedang habis dan dikeluarkan dari keranjang.'], $baru->pesan());
        $this->assertSame([$a->id => 1], $this->session->get('keranjang'));

        // Pesan hanya muncul sekali: permintaan berikutnya tidak mengulanginya.
        $this->assertSame([], (new Keranjang($this->session))->pesan());
    }

    public function test_menu_yang_dihapus_dikeluarkan_dengan_pesan(): void
    {
        $menu = $this->menu('Menu Lama', 20000);
        $this->keranjang->tambah($menu->id);
        $menu->delete();

        $baru = new Keranjang($this->session);

        $this->assertTrue($baru->kosong());
        $this->assertSame(['Satu menu sudah tidak tersedia dan dikeluarkan dari keranjang.'], $baru->pesan());
    }

    public function test_keranjang_kosong_tidak_melakukan_query(): void
    {
        DB::enableQueryLog();

        $this->keranjang->jumlahItem();
        $this->keranjang->total();

        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_isi_dibaca_dari_database_sekali_per_permintaan(): void
    {
        $a = $this->menu('A', 10000);
        $b = $this->menu('B', 20000);
        $this->keranjang->tambah($a->id);
        $this->keranjang->tambah($b->id);

        DB::enableQueryLog();
        DB::flushQueryLog();

        // Banyak pembacaan (badge, daftar, total) memakai satu query yang sama.
        $this->keranjang->items();
        $this->keranjang->jumlahItem();
        $this->keranjang->total();
        $this->keranjang->ringkasan();

        $this->assertCount(1, DB::getQueryLog());
    }

    // ---- ringkasan untuk browser ---------------------------------------------------------------

    public function test_ringkasan_berisi_angka_dan_format_rupiah_dari_server(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->keranjang->tambah($menu->id, 2);

        $ringkasan = $this->keranjang->ringkasan();

        $this->assertSame(2, $ringkasan['jumlah']);
        $this->assertSame(56000, $ringkasan['total']);
        $this->assertSame('Rp 56.000', $ringkasan['totalFormat']);
        $this->assertSame([], $ringkasan['pesan']);
        $this->assertSame([
            'id' => $menu->id,
            'nama' => 'Ayam Kriyuk',
            'harga' => 28000,
            'hargaFormat' => 'Rp 28.000',
            'jumlah' => 2,
            'subtotal' => 56000,
            'subtotalFormat' => 'Rp 56.000',
            'gambar' => null,
        ], $ringkasan['items'][0]);
    }

    public function test_urutan_item_mengikuti_urutan_penambahan(): void
    {
        $a = $this->menu('A', 10000);
        $b = $this->menu('B', 20000);
        $c = $this->menu('C', 30000);

        $this->keranjang->tambah($c->id);
        $this->keranjang->tambah($a->id);
        $this->keranjang->tambah($b->id);

        $this->assertSame(['C', 'A', 'B'], $this->keranjang->items()->map(fn ($x) => $x->menu->nama)->all());
    }
}
