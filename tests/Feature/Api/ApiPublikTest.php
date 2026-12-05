<?php

namespace Tests\Feature\Api;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_kategori_menampilkan_jumlah_menu(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Ayam']);
        Menu::factory()->count(2)->create(['kategori_id' => $kategori->id]);

        $this->getJson('/api/kategori')
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Ayam')
            ->assertJsonPath('data.0.jumlah_menu', 2);
    }

    public function test_daftar_menu_dipaginasi_dan_memuat_kategori(): void
    {
        Menu::factory()->count(15)->create();

        $this->getJson('/api/menu')
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('meta.total', 15)
            ->assertJsonStructure(['data' => [['id', 'nama', 'slug', 'harga', 'harga_format', 'gambar_url', 'tersedia', 'kategori' => ['nama', 'slug']]], 'links', 'meta']);
    }

    public function test_menu_bisa_difilter_dan_diurutkan(): void
    {
        $ayam = Kategori::factory()->create(['slug' => 'ayam']);
        Menu::factory()->create(['kategori_id' => $ayam->id, 'nama' => 'Ayam Murah', 'harga' => 10000]);
        Menu::factory()->create(['kategori_id' => $ayam->id, 'nama' => 'Ayam Mahal', 'harga' => 50000]);
        Menu::factory()->create(['nama' => 'Es Teh Lain', 'harga' => 5000]);

        $this->getJson('/api/menu?kategori=ayam&urutan=termahal')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nama', 'Ayam Mahal');

        $this->getJson('/api/menu?q=Es Teh')->assertJsonCount(1, 'data');
    }

    public function test_menu_yang_sudah_dihapus_tidak_muncul(): void
    {
        $menu = Menu::factory()->create();
        $menu->delete();

        $this->getJson('/api/menu')->assertJsonCount(0, 'data');
        $this->getJson('/api/menu/'.$menu->slug)->assertNotFound();
    }

    public function test_parameter_tidak_valid_ditolak_dengan_pesan_indonesia(): void
    {
        $this->getJson('/api/menu?urutan=acak&per_halaman=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['urutan', 'per_halaman']);
    }

    public function test_detail_menu_dan_menu_tak_dikenal(): void
    {
        $menu = Menu::factory()->create();

        $this->getJson('/api/menu/'.$menu->slug)->assertOk()->assertJsonPath('data.slug', $menu->slug);
        $this->getJson('/api/menu/tidak-ada')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_pengumuman_hanya_yang_terbit_dan_isi_hanya_di_detail(): void
    {
        $terbit = Pengumuman::factory()->create();
        Pengumuman::factory()->draf()->create();
        Pengumuman::factory()->create(['diterbitkan_pada' => now()->addDay()]);

        $this->getJson('/api/pengumuman')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.isi');

        $this->getJson('/api/pengumuman/'.$terbit->slug)->assertOk()->assertJsonPath('data.isi', $terbit->isi);
    }

    public function test_pengumuman_draf_tidak_bisa_dibuka_lewat_slug(): void
    {
        $draf = Pengumuman::factory()->draf()->create();

        $this->getJson('/api/pengumuman/'.$draf->slug)->assertNotFound();
    }

    /** Data pribadi hanya lewat token: pesanan butuh login, dan tidak ada endpoint daftar semua akun untuk publik. */
    public function test_data_pesanan_butuh_token_dan_daftar_akun_tidak_publik(): void
    {
        $this->getJson('/api/pesanan')->assertUnauthorized();
        $this->getJson('/api/users')->assertNotFound();
        $this->getJson('/api/admin/akun')->assertUnauthorized();
    }
}
