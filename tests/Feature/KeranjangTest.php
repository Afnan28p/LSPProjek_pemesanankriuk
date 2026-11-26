<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class KeranjangTest extends TestCase
{
    use RefreshDatabase;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kategori = Kategori::factory()->create(['nama' => 'Ayam goreng']);
    }

    private function menu(string $nama = 'Ayam Kriyuk', int $harga = 28000, array $atribut = []): Menu
    {
        return Menu::factory()->for($this->kategori)->create($atribut + ['nama' => $nama, 'harga' => $harga]);
    }

    // ---- tambah --------------------------------------------------------------------------------

    public function test_tambah_membalas_json_berisi_keranjang_terbaru(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id])
            ->assertOk()
            ->assertJsonPath('pesan', 'Ditambahkan ke keranjang.')
            ->assertJsonPath('keranjang.jumlah', 1)
            ->assertJsonPath('keranjang.total', 28000)
            ->assertJsonPath('keranjang.totalFormat', 'Rp 28.000')
            ->assertJsonPath('keranjang.items.0.id', $menu->id)
            ->assertJsonPath('keranjang.items.0.nama', 'Ayam Kriyuk')
            ->assertJsonPath('keranjang.items.0.jumlah', 1)
            ->assertJsonPath('keranjang.items.0.subtotalFormat', 'Rp 28.000');
    }

    public function test_menambah_menu_yang_sama_menumpuk_jumlahnya(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id]);
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 2])
            ->assertJsonPath('keranjang.items.0.jumlah', 3)
            ->assertJsonPath('keranjang.total', 3 * 28000);
    }

    public function test_harga_atau_nama_dari_browser_diabaikan_total_selalu_dari_database(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->postJson('/keranjang/tambah', [
            'menu_id' => $menu->id, 'harga' => 1, 'total' => 1, 'nama' => 'Gratis', 'subtotal' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('keranjang.total', 28000)
            ->assertJsonPath('keranjang.items.0.harga', 28000)
            ->assertJsonPath('keranjang.items.0.nama', 'Ayam Kriyuk');
    }

    public function test_menu_habis_ditolak_dengan_422_dan_pesan(): void
    {
        $menu = $this->menu('Burger Habis', 25000, ['tersedia' => false]);

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Burger Habis sedang habis.')
            ->assertJsonPath('keranjang.jumlah', 0);
    }

    public function test_menu_yang_tidak_ada_atau_dihapus_ditolak(): void
    {
        $menu = $this->menu();
        $menu->delete();

        $this->postJson('/keranjang/tambah', ['menu_id' => 999999])
            ->assertStatus(422)->assertJsonPath('message', 'Menu ini sudah tidak tersedia.');
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id])
            ->assertStatus(422)->assertJsonPath('message', 'Menu ini sudah tidak tersedia.');
    }

    public function test_batas_20_porsi_per_menu_ditegakkan_di_server(): void
    {
        $menu = $this->menu('Es Teh', 10000);

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 20])->assertOk();

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Maksimal 20 porsi untuk Es Teh.')
            ->assertJsonPath('keranjang.items.0.jumlah', 20);
    }

    public static function permintaanTambahTidakValid(): array
    {
        return [
            'tanpa menu_id' => [[]],
            'menu_id bukan angka' => [['menu_id' => 'abc']],
            'menu_id nol' => [['menu_id' => 0]],
            'menu_id array' => [['menu_id' => [1]]],
            'jumlah nol' => [['menu_id' => 1, 'jumlah' => 0]],
            'jumlah 21' => [['menu_id' => 1, 'jumlah' => 21]],
            'jumlah negatif' => [['menu_id' => 1, 'jumlah' => -3]],
            'jumlah bukan angka' => [['menu_id' => 1, 'jumlah' => 'banyak']],
            'jumlah desimal' => [['menu_id' => 1, 'jumlah' => 1.5]],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('permintaanTambahTidakValid')]
    public function test_validasi_tambah(array $data): void
    {
        $this->postJson('/keranjang/tambah', $data)->assertStatus(422)->assertJsonStructure(['message', 'errors']);
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        $menu = $this->menu();

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 21])
            ->assertJsonPath('errors.jumlah.0', 'Jumlah harus antara 1 dan 20.');
    }

    // ---- ubah ----------------------------------------------------------------------------------

    public function test_ubah_mengatur_jumlah_dan_mengembalikan_keranjang_terbaru(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id]);

        $this->patchJson("/keranjang/{$menu->id}", ['jumlah' => 5])
            ->assertOk()
            ->assertJsonPath('keranjang.items.0.jumlah', 5)
            ->assertJsonPath('keranjang.total', 5 * 28000)
            ->assertJsonPath('keranjang.jumlah', 5);
    }

    public static function jumlahUbahTidakValid(): array
    {
        return ['nol' => [0], 'negatif' => [-1], 'terlalu besar' => [21], 'bukan angka' => ['x'], 'kosong' => [null]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('jumlahUbahTidakValid')]
    public function test_ubah_menolak_jumlah_di_luar_1_sampai_20(mixed $jumlah): void
    {
        $menu = $this->menu();
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 4]);

        $this->patchJson("/keranjang/{$menu->id}", ['jumlah' => $jumlah])->assertStatus(422)->assertJsonStructure(['errors' => ['jumlah']]);

        $this->getJson('/keranjang')->assertOk(); // jumlah di keranjang tidak berubah
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id])->assertJsonPath('keranjang.items.0.jumlah', 5);
    }

    public function test_ubah_menu_yang_tidak_ada_di_keranjang_ditolak(): void
    {
        $menu = $this->menu();

        $this->patchJson("/keranjang/{$menu->id}", ['jumlah' => 2])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Menu ini tidak ada di keranjangmu.');
    }

    public function test_id_menu_di_url_harus_angka(): void
    {
        $this->patchJson('/keranjang/abc', ['jumlah' => 2])->assertNotFound();
        $this->deleteJson('/keranjang/abc')->assertNotFound();
    }

    // ---- hapus ---------------------------------------------------------------------------------

    public function test_hapus_mengeluarkan_menu_dari_keranjang(): void
    {
        $a = $this->menu('A', 10000);
        $b = $this->menu('B', 20000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $a->id]);
        $this->postJson('/keranjang/tambah', ['menu_id' => $b->id, 'jumlah' => 2]);

        $this->deleteJson("/keranjang/{$a->id}")
            ->assertOk()
            ->assertJsonPath('pesan', 'Dihapus dari keranjang.')
            ->assertJsonCount(1, 'keranjang.items')
            ->assertJsonPath('keranjang.items.0.id', $b->id)
            ->assertJsonPath('keranjang.total', 40000);
    }

    public function test_hapus_menu_yang_tidak_ada_di_keranjang_tidak_error(): void
    {
        $this->deleteJson('/keranjang/12345')->assertOk()->assertJsonPath('keranjang.jumlah', 0);
    }

    public function test_menu_yang_sudah_dihapus_admin_tetap_bisa_dibuang_dari_keranjang(): void
    {
        $menu = $this->menu();
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id]);
        $menu->delete();

        // Tidak 404: pembeli harus bisa membersihkan keranjangnya sendiri.
        $this->deleteJson("/keranjang/{$menu->id}")->assertOk()->assertJsonPath('keranjang.jumlah', 0);
    }

    // ---- sinkron dengan database ---------------------------------------------------------------

    public function test_menu_yang_menjadi_habis_dikeluarkan_dan_pesannya_dikirim_ke_browser(): void
    {
        $a = $this->menu('Ayam Kriyuk', 28000);
        $b = $this->menu('Es Teh', 10000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $a->id]);
        $this->postJson('/keranjang/tambah', ['menu_id' => $b->id]);

        $b->update(['tersedia' => false]);

        $this->postJson('/keranjang/tambah', ['menu_id' => $a->id])
            ->assertOk()
            ->assertJsonPath('keranjang.items.0.jumlah', 2)
            ->assertJsonCount(1, 'keranjang.items')
            ->assertJsonPath('keranjang.pesan.0', 'Es Teh sedang habis dan dikeluarkan dari keranjang.');
    }

    public function test_harga_yang_berubah_di_database_langsung_dipakai(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 2]);

        $menu->update(['harga' => 30000]);

        $this->patchJson("/keranjang/{$menu->id}", ['jumlah' => 3])->assertJsonPath('keranjang.total', 90000);
    }

    // ---- tanpa JavaScript (form biasa) ---------------------------------------------------------

    public function test_form_biasa_tambah_kembali_ke_halaman_asal_dengan_toast(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->from('/menu')
            ->post('/keranjang/tambah', ['menu_id' => $menu->id])
            ->assertRedirect('/menu')
            ->assertSessionHas('success', 'Ditambahkan ke keranjang.');

        $this->get('/keranjang')->assertSee('Rp 28.000');
    }

    public function test_form_biasa_gagal_kembali_dengan_toast_error(): void
    {
        $habis = $this->menu('Burger Habis', 25000, ['tersedia' => false]);

        $this->from('/menu')
            ->post('/keranjang/tambah', ['menu_id' => $habis->id])
            ->assertRedirect('/menu')
            ->assertSessionHas('error', 'Burger Habis sedang habis.');

        $this->from('/menu')
            ->post('/keranjang/tambah', ['menu_id' => 'abc'])
            ->assertRedirect('/menu')
            ->assertSessionHas('error');
    }

    public function test_form_biasa_ubah_dan_hapus(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->post('/keranjang/tambah', ['menu_id' => $menu->id]);

        $this->from('/keranjang')->patch("/keranjang/{$menu->id}", ['jumlah' => 4])
            ->assertRedirect('/keranjang')->assertSessionHas('success', 'Jumlah diperbarui.');
        $this->get('/keranjang')->assertSee('Rp 112.000');

        $this->from('/keranjang')->delete("/keranjang/{$menu->id}")
            ->assertRedirect('/keranjang')->assertSessionHas('success', 'Dihapus dari keranjang.');
    }

    public function test_tanpa_referer_form_biasa_diarahkan_ke_halaman_keranjang(): void
    {
        $menu = $this->menu();

        $this->post('/keranjang/tambah', ['menu_id' => $menu->id])->assertRedirect(route('keranjang'));
    }

    // ---- halaman /keranjang dan header ---------------------------------------------------------

    public function test_halaman_keranjang_terbuka_untuk_tamu_dengan_empty_state(): void
    {
        $this->get('/keranjang')
            ->assertOk()
            ->assertSee('Keranjang')
            ->assertSee('Keranjangmu masih kosong')
            ->assertSee('Lihat menu');
    }

    public function test_halaman_keranjang_menampilkan_versi_noscript_dengan_form_dan_total(): void
    {
        $a = $this->menu('Ayam Kriyuk', 28000);
        $b = $this->menu('Es Teh', 10000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $a->id, 'jumlah' => 2]);
        $this->postJson('/keranjang/tambah', ['menu_id' => $b->id]);

        $html = $this->get('/keranjang')
            ->assertOk()
            ->assertSee('Ayam Kriyuk')->assertSee('Es Teh')
            ->assertSee('Rp 66.000')
            ->assertSee('Lanjut ke checkout')
            ->assertSee('action="'.route('keranjang.ubah', $a->id).'"', false)
            ->assertSee('action="'.route('keranjang.hapus', $b->id).'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->getContent();

        $this->assertStringContainsString('<noscript>', $html);
    }

    public function test_keadaan_keranjang_dikirim_ke_store_alpine_dan_badge_dirender_server(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 3]);

        $this->get('/menu')
            ->assertSee('$store.keranjang.isi(', false)
            ->assertSee('aria-label="Keranjang belanja, 3 item"', false)
            ->assertSee('totalFormat', false)
            ->assertSee('Rp 84.000');
    }

    public function test_header_tanpa_isi_menampilkan_nol(): void
    {
        $this->get('/')->assertSee('aria-label="Keranjang belanja, 0 item"', false);
    }

    public function test_tombol_keranjang_membuka_sheet_kecuali_di_halaman_keranjang(): void
    {
        $this->get('/menu')
            ->assertSee('modal-buka&#039;, &#039;keranjang&#039;', false)
            ->assertSee('aria-labelledby="sheet-keranjang-judul"', false);

        // Di /keranjang tombol cukup menautkan ke halaman itu (tanpa pencegahan klik).
        $html = $this->get('/keranjang')->getContent();
        $this->assertStringNotContainsString('x-on:click.prevent', $html);
    }

    public function test_kartu_menu_punya_form_tambah_dan_stepper(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->get('/menu')
            ->assertSee('action="'.route('keranjang.tambah').'"', false)
            ->assertSee('name="menu_id" value="'.$menu->id.'"', false)
            ->assertSee('Kurangi jumlah Ayam Kriyuk', false)
            ->assertSee('Tambah jumlah Ayam Kriyuk', false)
            ->assertSee('$store.keranjang.qty('.$menu->id.')', false);
    }

    // ---- sesi ----------------------------------------------------------------------------------

    public function test_keranjang_tetap_ada_setelah_pengunjung_login(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        User::factory()->create(['email' => 'budi@contoh.com']);

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id, 'jumlah' => 2]);
        $this->post('/masuk', ['email' => 'budi@contoh.com', 'password' => 'password'])->assertRedirect();

        $this->getJson('/keranjang')->assertOk();
        $this->get('/keranjang')->assertSee('Rp 56.000');
    }

    public function test_keranjang_dua_pengunjung_terpisah(): void
    {
        $menu = $this->menu();

        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id]);
        $this->flushSession();

        $this->get('/keranjang')->assertSee('Keranjangmu masih kosong')->assertDontSee('noscript-item');
        $this->postJson('/keranjang/tambah', ['menu_id' => $menu->id])->assertJsonPath('keranjang.jumlah', 1);
    }

    public function test_rute_keranjang_dilindungi_csrf_lewat_grup_web(): void
    {
        foreach (['keranjang.tambah', 'keranjang.ubah', 'keranjang.hapus'] as $nama) {
            $this->assertContains('web', Route::getRoutes()->getByName($nama)->gatherMiddleware(), $nama);
        }
    }

    // ---- performa ------------------------------------------------------------------------------

    public function test_jumlah_query_halaman_menu_tetap_walau_keranjang_berisi_banyak(): void
    {
        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/menu')->assertOk();

            return count(DB::getQueryLog());
        };

        $satu = $this->menu('Satu');
        $this->postJson('/keranjang/tambah', ['menu_id' => $satu->id]);
        $sedikit = $hitung();

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/keranjang/tambah', ['menu_id' => $this->menu("Menu {$i}")->id]);
        }
        $banyak = $hitung();

        // Isi keranjang dibaca dengan satu query (whereIn), berapa pun banyaknya item.
        $this->assertSame($sedikit, $banyak);
    }
}
