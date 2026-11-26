<?php

namespace Tests\Feature\Models;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_dibuat_otomatis_dari_nama(): void
    {
        $menu = Menu::factory()->create(['nama' => 'Ayam Kriyuk Original']);

        $this->assertSame('ayam-kriyuk-original', $menu->slug);
    }

    public function test_slug_bentrok_mendapat_akhiran_angka(): void
    {
        $kategori = Kategori::factory()->create();

        $a = Menu::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Paket Hemat']);
        $b = Menu::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Paket Hemat']);
        $c = Menu::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Paket  Hemat!']);

        $this->assertSame('paket-hemat', $a->slug);
        $this->assertSame('paket-hemat-2', $b->slug);
        $this->assertSame('paket-hemat-3', $c->slug);
    }

    public function test_slug_menu_yang_di_soft_delete_tetap_dianggap_terpakai(): void
    {
        $lama = Menu::factory()->create(['nama' => 'Burger Kriyuk']);
        $lama->delete();

        $baru = Menu::factory()->create(['nama' => 'Burger Kriyuk']);

        // Unique index database masih memegang slug lama, jadi slug baru harus berbeda.
        $this->assertSame('burger-kriyuk-2', $baru->slug);
    }

    public function test_slug_dibuat_ulang_saat_nama_berubah(): void
    {
        $menu = Menu::factory()->create(['nama' => 'Es Teh']);

        $menu->update(['nama' => 'Es Teh Lemon']);

        $this->assertSame('es-teh-lemon', $menu->fresh()->slug);
    }

    public function test_slug_tidak_berubah_bila_nama_tidak_berubah(): void
    {
        $menu = Menu::factory()->create(['nama' => 'Es Teh']);
        $slugAwal = $menu->slug;

        $menu->update(['harga' => 9000]);

        $this->assertSame($slugAwal, $menu->fresh()->slug);
    }

    public function test_rename_ke_nama_yang_sudah_ada_tidak_bentrok_dengan_dirinya_sendiri(): void
    {
        $menu = Menu::factory()->create(['nama' => 'Es Teh']);
        Menu::factory()->create(['nama' => 'Es Jeruk']);

        // Disimpan ulang dengan nama yang sama (tanpa perubahan) tidak boleh menjadi "es-teh-2".
        $menu->update(['nama' => 'Es Teh']);
        $this->assertSame('es-teh', $menu->fresh()->slug);

        // Menjadi nama yang sama dengan baris lain: bentrok, jadi diberi akhiran.
        $menu->update(['nama' => 'Es Jeruk']);
        $this->assertSame('es-jeruk-2', $menu->fresh()->slug);
    }

    public function test_slug_yang_diisi_manual_dihormati(): void
    {
        $menu = Menu::factory()->create(['nama' => 'Es Teh', 'slug' => 'teh-dingin']);

        $this->assertSame('teh-dingin', $menu->slug);
    }

    public function test_kategori_dan_pengumuman_memakai_trait_yang_sama(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Ayam Goreng']);
        $pengumuman = Pengumuman::factory()->create(['judul' => 'Promo Akhir Pekan']);
        $kembar = Pengumuman::factory()->create(['judul' => 'Promo Akhir Pekan']);

        $this->assertSame('ayam-goreng', $kategori->slug);
        $this->assertSame('promo-akhir-pekan', $pengumuman->slug);
        $this->assertSame('promo-akhir-pekan-2', $kembar->slug);
    }
}
