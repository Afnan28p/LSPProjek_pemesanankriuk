<?php

namespace Tests\Feature\Admin;

use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class MenuAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Kategori $ayam;

    private Kategori $minuman;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
        $this->ayam = Kategori::factory()->create(['nama' => 'Ayam goreng', 'urutan' => 1]);
        $this->minuman = Kategori::factory()->create(['nama' => 'Minuman', 'urutan' => 2]);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    private function data(array $ganti = []): array
    {
        return $ganti + [
            'kategori_id' => $this->ayam->id,
            'nama' => 'Ayam Kriyuk Spesial',
            'deskripsi' => 'Ayam goreng tepung renyah dengan bumbu rahasia.',
            'harga' => '28.000',
            'tersedia' => '1',
        ];
    }

    private function menu(array $atribut = []): Menu
    {
        return Menu::factory()->for($this->ayam)->create($atribut + ['nama' => 'Ayam Kriyuk', 'harga' => 28000]);
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_tamu_dan_pelanggan_tidak_bisa_mengakses(): void
    {
        $m = $this->menu();
        $semua = [
            ['get', '/admin/menu'], ['get', '/admin/menu/create'], ['post', '/admin/menu'], ['get', "/admin/menu/{$m->id}/edit"],
            ['put', "/admin/menu/{$m->id}"], ['delete', "/admin/menu/{$m->id}"], ['post', "/admin/menu/{$m->id}/pulihkan"],
            ['patch', "/admin/menu/{$m->id}/toggle"], ['post', '/admin/kategori'], ['put', "/admin/kategori/{$this->ayam->id}"], ['delete', "/admin/kategori/{$this->ayam->id}"],
        ];

        foreach ($semua as [$metode, $url]) {
            $this->{$metode}($url, $this->data())->assertRedirect(route('login'));
        }
        $pelanggan = User::factory()->create();
        foreach ($semua as [$metode, $url]) {
            $this->actingAs($pelanggan)->{$metode}($url, $this->data())->assertForbidden();
        }

        $this->assertSame('Ayam Kriyuk', $m->fresh()->nama);
        $this->assertDatabaseCount('kategori', 2);
    }

    // ---- daftar --------------------------------------------------------------------------------

    public function test_daftar_menampilkan_thumbnail_kategori_harga_dan_toggle(): void
    {
        $this->menu(['nama' => 'Ayam Kriyuk', 'harga' => 28000]);

        $this->sebagaiAdmin()->get('/admin/menu')
            ->assertOk()->assertSee('Ayam Kriyuk')->assertSee('Ayam goreng')->assertSee('Rp 28.000')
            ->assertSee('toggleMenu', false)->assertSee('role="switch"', false)
            ->assertSee('Tambah menu')->assertSee('Kategori');
    }

    public function test_cari_filter_kategori_dan_pagination(): void
    {
        $this->menu(['nama' => 'Ayam Kriyuk']);
        Menu::factory()->for($this->minuman)->create(['nama' => 'Es Teh Manis']);

        $this->sebagaiAdmin()->get('/admin/menu?q=Teh')->assertSee('Es Teh Manis')->assertDontSee('Ayam Kriyuk');
        $this->get('/admin/menu?kategori='.$this->ayam->id)->assertSee('Ayam Kriyuk')->assertDontSee('Es Teh Manis');
        $this->get('/admin/menu?kategori=9999')->assertSee('Ayam Kriyuk')->assertSee('Es Teh Manis');
        $this->get('/admin/menu?q=%25')->assertSee('Tidak ada menu yang cocok');

        Menu::factory()->for($this->ayam)->count(12)->create();
        $this->get('/admin/menu')->assertSee('page=2', false);
        $this->get('/admin/menu?page=9')->assertRedirect(route('admin.menu.index', ['page' => 2]));
    }

    public function test_daftar_jumlah_query_tetap(): void
    {
        $this->menu();
        DB::enableQueryLog();
        $this->sebagaiAdmin()->get('/admin/menu')->assertOk();
        $awal = count(DB::getQueryLog());

        Menu::factory()->for($this->minuman)->count(6)->create();
        DB::flushQueryLog();
        $this->get('/admin/menu')->assertOk();

        $this->assertSame($awal, count(DB::getQueryLog()));
    }

    // ---- tambah --------------------------------------------------------------------------------

    public function test_tambah_menu_dengan_gambar(): void
    {
        $this->sebagaiAdmin()->get('/admin/menu/create')->assertOk()->assertSee('Tambah menu')->assertSee('pratinjauHarga', false)->assertSee('multipart/form-data', false);

        $this->post(route('admin.menu.store'), $this->data(['populer' => '1', 'gambar' => UploadedFile::fake()->image('ayam.jpg', 400, 300)->size(100)]))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('success', 'Menu "Ayam Kriyuk Spesial" ditambahkan.');

        $m = Menu::query()->sole();
        $this->assertSame('ayam-kriyuk-spesial', $m->slug);
        $this->assertSame(28000, $m->harga);
        $this->assertTrue($m->tersedia);
        $this->assertTrue($m->populer);
        $this->assertSame($this->ayam->id, $m->kategori_id);
        Storage::disk('public')->assertExists($m->gambar);
        $this->assertStringStartsWith('menu/', $m->gambar);
    }

    public function test_checkbox_tidak_dicentang_berarti_false(): void
    {
        // Browser tidak mengirim kolom checkbox yang tidak dicentang, jadi kuncinya benar-benar tidak ada.
        $this->sebagaiAdmin()->post(route('admin.menu.store'), array_diff_key($this->data(), ['tersedia' => 1]));

        $m = Menu::query()->sole();
        $this->assertFalse($m->tersedia);
        $this->assertFalse($m->populer);
    }

    public function test_harga_boleh_ditulis_dengan_titik_atau_rp(): void
    {
        foreach (['28000', '28.000', 'Rp 28.000'] as $i => $harga) {
            $this->sebagaiAdmin()->post(route('admin.menu.store'), $this->data(['nama' => "Menu harga {$i}", 'harga' => $harga]))->assertSessionHasNoErrors();
        }

        $this->assertSame([28000], Menu::query()->pluck('harga')->unique()->values()->all());
    }

    public function test_validasi_isian(): void
    {
        $this->sebagaiAdmin()->post(route('admin.menu.store'), [])->assertSessionHasErrors(['kategori_id', 'nama', 'deskripsi', 'harga']);

        $this->post(route('admin.menu.store'), $this->data(['nama' => 'ab', 'deskripsi' => 'pendek', 'harga' => '100', 'kategori_id' => 9999]))
            ->assertSessionHasErrors(['nama', 'deskripsi', 'harga', 'kategori_id']);
        $this->post(route('admin.menu.store'), $this->data(['harga' => '1.000.001']))->assertSessionHasErrors(['harga' => 'Harga maksimal Rp 1.000.000.']);
        $this->post(route('admin.menu.store'), $this->data(['harga' => 'abc']))->assertSessionHasErrors('harga');

        $this->assertDatabaseCount('menu', 0);
    }

    public function test_nama_kembar_ditolak_tetapi_boleh_bila_menu_lama_sudah_dihapus(): void
    {
        $lama = $this->menu(['nama' => 'Ayam Kriyuk Spesial']);

        $this->sebagaiAdmin()->post(route('admin.menu.store'), $this->data())->assertSessionHasErrors(['nama' => 'Sudah ada menu dengan nama ini.']);

        $lama->delete();
        $this->post(route('admin.menu.store'), $this->data())->assertSessionHasNoErrors();
        $this->assertSame(['ayam-kriyuk-spesial', 'ayam-kriyuk-spesial-2'], Menu::withTrashed()->orderBy('id')->pluck('slug')->all());
    }

    public function test_gambar_harus_jpg_png_webp_maksimal_2_mb(): void
    {
        $this->sebagaiAdmin();
        $this->post(route('admin.menu.store'), $this->data(['gambar' => UploadedFile::fake()->create('a.pdf', 50, 'application/pdf')]))->assertSessionHasErrors('gambar');
        $this->post(route('admin.menu.store'), $this->data(['gambar' => UploadedFile::fake()->image('b.jpg')->size(2049)]))->assertSessionHasErrors(['gambar' => 'Ukuran gambar maksimal 2 MB.']);

        $this->assertDatabaseCount('menu', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    // ---- ubah ----------------------------------------------------------------------------------

    public function test_ubah_menu_dan_ganti_gambar_menghapus_file_lama(): void
    {
        $this->sebagaiAdmin()->post(route('admin.menu.store'), $this->data(['gambar' => UploadedFile::fake()->image('lama.jpg')->size(50)]));
        $m = Menu::query()->sole();
        $lama = $m->gambar;

        $this->get(route('admin.menu.edit', $m))->assertOk()->assertSee('Ayam Kriyuk Spesial')->assertSee('Gambar saat ini');
        $this->put(route('admin.menu.update', $m), $this->data(['nama' => 'Ayam Kriyuk Baru', 'harga' => '30000', 'kategori_id' => $this->minuman->id, 'gambar' => UploadedFile::fake()->image('baru.png')->size(50)]))
            ->assertRedirect(route('admin.menu.index'))->assertSessionHas('success');

        $m->refresh();
        $this->assertSame('Ayam Kriyuk Baru', $m->nama);
        $this->assertSame(30000, $m->harga);
        $this->assertSame($this->minuman->id, $m->kategori_id);
        $this->assertNotSame($lama, $m->gambar);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($m->gambar);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_hapus_gambar_tanpa_pengganti_dan_tanpa_menyentuh_bila_tidak_diubah(): void
    {
        $this->sebagaiAdmin()->post(route('admin.menu.store'), $this->data(['gambar' => UploadedFile::fake()->image('a.jpg')->size(50)]));
        $m = Menu::query()->sole();
        $gambar = $m->gambar;

        $this->put(route('admin.menu.update', $m), $this->data(['nama' => 'Hanya ganti nama']));
        $this->assertSame($gambar, $m->fresh()->gambar);
        Storage::disk('public')->assertExists($gambar);

        $this->put(route('admin.menu.update', $m), $this->data(['nama' => 'Hanya ganti nama', 'hapus_gambar' => '1']));
        $this->assertNull($m->fresh()->gambar);
        Storage::disk('public')->assertMissing($gambar);
    }

    public function test_nama_sendiri_tidak_dianggap_kembar_saat_ubah(): void
    {
        $m = $this->menu(['nama' => 'Ayam Kriyuk Spesial']);

        $this->sebagaiAdmin()->put(route('admin.menu.update', $m), $this->data())->assertSessionHasNoErrors();
    }

    public function test_kegagalan_database_saat_ubah_menghapus_gambar_baru_dan_mempertahankan_yang_lama(): void
    {
        $this->sebagaiAdmin()->post(route('admin.menu.store'), $this->data(['gambar' => UploadedFile::fake()->image('a.jpg')->size(50)]));
        $m = Menu::query()->sole();
        $lama = $m->gambar;

        Menu::updating(fn () => throw new RuntimeException('gagal'));
        try {
            $this->put(route('admin.menu.update', $m), $this->data(['gambar' => UploadedFile::fake()->image('b.jpg')->size(50)]))->assertStatus(500);
        } finally {
            Menu::flushEventListeners();
        }

        Storage::disk('public')->assertExists($lama);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    // ---- toggle --------------------------------------------------------------------------------

    public function test_toggle_tersedia_dan_populer_membalas_json(): void
    {
        $m = $this->menu(['tersedia' => true, 'populer' => false]);

        $this->sebagaiAdmin()->patchJson(route('admin.menu.toggle', $m), ['tersedia' => false])
            ->assertOk()->assertJson(['tersedia' => false, 'populer' => false, 'pesan' => 'Ayam Kriyuk ditandai habis.']);
        $this->assertFalse($m->fresh()->tersedia);

        $this->patchJson(route('admin.menu.toggle', $m), ['populer' => true])
            ->assertOk()->assertJson(['tersedia' => false, 'populer' => true, 'pesan' => 'Ayam Kriyuk ditandai populer.']);

        $this->patchJson(route('admin.menu.toggle', $m), ['tersedia' => true])->assertJsonPath('pesan', 'Ayam Kriyuk ditandai tersedia.');
        $this->patchJson(route('admin.menu.toggle', $m), ['populer' => false])->assertJsonPath('pesan', 'Ayam Kriyuk tidak lagi populer.');
    }

    public function test_toggle_menolak_nilai_tidak_valid_dan_kolom_lain(): void
    {
        $m = $this->menu(['harga' => 28000]);

        $this->sebagaiAdmin()->patchJson(route('admin.menu.toggle', $m), [])->assertStatus(422);
        $this->patchJson(route('admin.menu.toggle', $m), ['tersedia' => 'mungkin'])->assertStatus(422);
        // Kolom lain (harga, nama) tidak bisa diubah lewat toggle.
        $this->patchJson(route('admin.menu.toggle', $m), ['tersedia' => false, 'harga' => 1, 'nama' => 'Dibajak'])->assertOk();

        $m->refresh();
        $this->assertSame(28000, $m->harga);
        $this->assertSame('Ayam Kriyuk', $m->nama);
    }

    public function test_menu_yang_ditandai_habis_ditolak_di_keranjang(): void
    {
        $m = $this->menu();
        $this->sebagaiAdmin()->patchJson(route('admin.menu.toggle', $m), ['tersedia' => false]);

        $this->postJson('/keranjang/tambah', ['menu_id' => $m->id])->assertStatus(422);
    }

    // ---- soft delete dan pulihkan --------------------------------------------------------------

    public function test_hapus_adalah_soft_delete_dan_riwayat_pesanan_aman(): void
    {
        $m = $this->menu(['nama' => 'Ayam Kriyuk', 'harga' => 28000, 'gambar' => 'menu/ayam.jpg']);
        Storage::disk('public')->put('menu/ayam.jpg', 'x');
        $pesanan = Pesanan::factory()->denganDetail([[$m, 2]])->create();

        $this->sebagaiAdmin()->delete(route('admin.menu.destroy', $m))
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('success', fn ($p) => str_contains($p, 'Menu "Ayam Kriyuk" dihapus'));

        $this->assertSoftDeleted('menu', ['id' => $m->id]);
        // Gambar dipertahankan supaya menu bisa dipulihkan lengkap.
        Storage::disk('public')->assertExists('menu/ayam.jpg');
        // Snapshot di detail pesanan tidak berubah.
        $detail = DetailPesanan::query()->where('pesanan_id', $pesanan->id)->sole();
        $this->assertSame('Ayam Kriyuk', $detail->nama_menu);
        $this->assertSame(28000, $detail->harga);
        $this->assertSame(56000, $pesanan->fresh()->total);

        $this->get('/menu'); // habiskan toast (flash) yang memuat nama menu
        $this->get('/menu')->assertDontSee('Ayam Kriyuk');
        $this->get('/admin/menu')->assertDontSee('Ayam Kriyuk');
    }

    public function test_filter_terhapus_menampilkan_dan_memulihkan_menu(): void
    {
        $aktif = $this->menu(['nama' => 'Menu Aktif']);
        $hapus = $this->menu(['nama' => 'Menu Dihapus']);
        $hapus->delete();

        $this->sebagaiAdmin()->get('/admin/menu?status=terhapus')
            ->assertSee('Menu Dihapus')->assertDontSee('Menu Aktif')->assertSee('Pulihkan')
            ->assertDontSee('role="switch"', false)->assertSeeInOrder(['Aktif', '1', 'Terhapus', '1']);

        $this->post(route('admin.menu.pulihkan', $hapus))
            ->assertRedirect(route('admin.menu.index', ['status' => 'terhapus']))
            ->assertSessionHas('success', 'Menu "Menu Dihapus" dipulihkan.');

        $this->assertNull($hapus->fresh()->deleted_at);
        $this->get('/menu')->assertSee('Menu Dihapus');
        $this->get('/admin/menu?status=terhapus')->assertSee('Tidak ada menu terhapus');
        $this->assertNotNull($aktif->fresh());
    }

    public function test_menu_terhapus_tidak_bisa_diubah_sebelum_dipulihkan(): void
    {
        $m = $this->menu();
        $m->delete();

        $this->sebagaiAdmin()->get(route('admin.menu.edit', $m->id))->assertNotFound();
        $this->put(route('admin.menu.update', $m->id), $this->data())->assertNotFound();
        $this->patchJson(route('admin.menu.toggle', $m->id), ['tersedia' => false])->assertNotFound();
        $this->delete(route('admin.menu.destroy', $m->id))->assertNotFound();
    }

    // ---- kategori ------------------------------------------------------------------------------

    public function test_tambah_dan_ubah_kategori(): void
    {
        $this->sebagaiAdmin()->post(route('admin.kategori.store'), ['nama' => 'Dessert', 'urutan' => 5])
            ->assertRedirect(route('admin.menu.index').'#kategori')->assertSessionHas('success', 'Kategori "Dessert" ditambahkan.');

        $k = Kategori::query()->where('nama', 'Dessert')->sole();
        $this->assertSame(5, $k->urutan);
        $this->assertSame('dessert', $k->slug);

        $this->put(route('admin.kategori.update', $k), ['nama' => 'Dessert Manis', 'urutan' => ''])->assertSessionHas('success');
        $this->assertSame('Dessert Manis', $k->fresh()->nama);
        $this->assertSame(0, $k->fresh()->urutan);

        $this->get('/admin/menu')->assertSee('Dessert Manis');
    }

    public function test_validasi_kategori_dan_modal_dibuka_ulang(): void
    {
        $this->sebagaiAdmin()->post(route('admin.kategori.store'), ['nama' => ''])
            ->assertRedirect(route('admin.menu.index').'#kategori')
            ->assertSessionHasErrors(['nama' => 'Nama kategori wajib diisi.'])
            ->assertSessionHas('kategori_gagal', 0);

        $this->post(route('admin.kategori.store'), ['nama' => 'Ayam goreng'])->assertSessionHasErrors(['nama' => 'Sudah ada kategori dengan nama ini.']);
        $this->post(route('admin.kategori.store'), ['nama' => 'Baru', 'urutan' => 1000])->assertSessionHasErrors('urutan');
        $this->put(route('admin.kategori.update', $this->ayam), ['nama' => 'Minuman'])->assertSessionHasErrors('nama')->assertSessionHas('kategori_gagal', $this->ayam->id);
        // Nama sendiri boleh dipertahankan saat ubah.
        $this->put(route('admin.kategori.update', $this->ayam), ['nama' => 'Ayam goreng', 'urutan' => 3])->assertSessionHasNoErrors();
    }

    public function test_kategori_kosong_bisa_dihapus(): void
    {
        $this->sebagaiAdmin()->delete(route('admin.kategori.destroy', $this->minuman))
            ->assertSessionHas('success', 'Kategori "Minuman" dihapus.');

        $this->assertDatabaseMissing('kategori', ['id' => $this->minuman->id]);
    }

    public function test_kategori_yang_masih_punya_menu_tidak_bisa_dihapus(): void
    {
        $this->menu();

        $this->sebagaiAdmin()->delete(route('admin.kategori.destroy', $this->ayam))
            ->assertRedirect(route('admin.menu.index').'#kategori')
            ->assertSessionHas('error', 'Kategori "Ayam goreng" tidak bisa dihapus karena masih punya 1 menu (termasuk yang sudah dihapus). Pindahkan atau hapus menunya dulu.');

        $this->assertDatabaseHas('kategori', ['id' => $this->ayam->id]);
    }

    public function test_kategori_dengan_menu_yang_sudah_di_soft_delete_tetap_tidak_bisa_dihapus(): void
    {
        $this->menu()->delete();

        $this->sebagaiAdmin()->delete(route('admin.kategori.destroy', $this->ayam))->assertSessionHas('error');

        $this->assertDatabaseHas('kategori', ['id' => $this->ayam->id]);
        $this->get('/admin/menu')->assertSee('(+1 terhapus)');
    }

    public function test_kategori_bisa_dihapus_setelah_menunya_dipindah(): void
    {
        $m = $this->menu();
        $this->sebagaiAdmin()->put(route('admin.menu.update', $m), $this->data(['nama' => 'Ayam Kriyuk', 'kategori_id' => $this->minuman->id]));

        $this->delete(route('admin.kategori.destroy', $this->ayam))->assertSessionHas('success');
    }

    public function test_dashboard_dan_katalog_ikut_berubah(): void
    {
        $m = $this->menu(['nama' => 'Menu Populer Uji', 'populer' => false]);
        $this->sebagaiAdmin()->patchJson(route('admin.menu.toggle', $m), ['populer' => true]);

        $this->get('/')->assertSee('Menu Populer Uji');
    }
}
