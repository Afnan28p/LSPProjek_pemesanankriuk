<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuKatalogTest extends TestCase
{
    use RefreshDatabase;

    private Kategori $ayam;

    private Kategori $burger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ayam = Kategori::factory()->create(['nama' => 'Ayam goreng', 'urutan' => 1]);
        $this->burger = Kategori::factory()->create(['nama' => 'Burger', 'urutan' => 2]);
    }

    private function menu(Kategori $kategori, string $nama, int $harga = 20000, array $atribut = []): Menu
    {
        return Menu::factory()->for($kategori)->create($atribut + ['nama' => $nama, 'harga' => $harga]);
    }

    /** Isi halaman dengan spasi dan baris baru dirapatkan, seperti yang dilihat pengguna. */
    private function teks(string $url): string
    {
        return preg_replace('/\s+/', ' ', $this->get($url)->getContent());
    }

    // ---- akses dan isi -------------------------------------------------------------------------

    public function test_katalog_bisa_dibuka_tamu_dan_menampilkan_semua_menu(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');
        $this->menu($this->burger, 'Kriyuk Burger Pedas');

        $this->get('/menu')
            ->assertOk()
            ->assertSee('Menu Kriyuk')
            ->assertSee('Ayam Kriyuk Original')
            ->assertSee('Kriyuk Burger Pedas')
            ->assertSee('2')
            ->assertSee('menu ditemukan');
    }

    public function test_menu_yang_dihapus_tidak_tampil(): void
    {
        $this->menu($this->ayam, 'Ayam Aktif');
        $this->menu($this->ayam, 'Ayam Dihapus')->delete();

        $this->get('/menu')->assertSee('Ayam Aktif')->assertDontSee('Ayam Dihapus');
    }

    // ---- filter kategori -----------------------------------------------------------------------

    public function test_filter_kategori_hanya_menampilkan_menu_kategori_itu(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');
        $this->menu($this->burger, 'Kriyuk Burger Pedas');

        $this->get('/menu?kategori=burger')
            ->assertSee('Kriyuk Burger Pedas')
            ->assertDontSee('Ayam Kriyuk Original');

        $this->assertStringContainsString('menu ditemukan di Burger', $this->teks('/menu?kategori=burger'));
    }

    public function test_chip_kategori_aktif_ditandai_dan_menautkan_dengan_benar(): void
    {
        $html = $this->get('/menu?kategori=burger')
            ->assertSee('href="'.route('menu', ['kategori' => 'ayam-goreng']).'"', false)
            ->getContent();

        // Hanya chip Burger yang aktif (navigasi header juga memakai aria-current untuk halaman Menu, jadi dicek per chip).
        $this->assertMatchesRegularExpression('~aria-current="page"[^>]*>\s*Burger~', $html);
        $this->assertDoesNotMatchRegularExpression('~aria-current="page"[^>]*>\s*Semua menu~', $html);
        $this->assertDoesNotMatchRegularExpression('~aria-current="page"[^>]*>\s*Ayam goreng~', $html);
    }

    public function test_tanpa_filter_chip_semua_menu_yang_aktif(): void
    {
        $this->assertMatchesRegularExpression('~aria-current="page"[^>]*>\s*Semua menu~', $this->get('/menu')->getContent());
    }

    public function test_kategori_tidak_dikenal_dianggap_tanpa_filter(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');
        $this->menu($this->burger, 'Kriyuk Burger Pedas');

        $this->get('/menu?kategori=tidak-ada')
            ->assertSee('Ayam Kriyuk Original')->assertSee('Kriyuk Burger Pedas');

        $this->get('/menu?kategori[]=burger')->assertOk()->assertSee('Ayam Kriyuk Original');
    }

    // ---- pencarian -----------------------------------------------------------------------------

    public function test_cari_berdasarkan_nama_tanpa_peduli_huruf_besar_kecil(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');
        $this->menu($this->burger, 'Kriyuk Burger Pedas');

        $this->get('/menu?q=BURGER')
            ->assertSee('Kriyuk Burger Pedas')->assertDontSee('Ayam Kriyuk Original')
            ->assertSee('untuk &ldquo;BURGER&rdquo;', false);
    }

    public function test_pencarian_digabung_dengan_filter_kategori(): void
    {
        $this->menu($this->ayam, 'Kriyuk Ayam Pedas');
        $this->menu($this->burger, 'Kriyuk Burger Pedas');

        $this->get('/menu?kategori=burger&q=pedas')
            ->assertSee('Kriyuk Burger Pedas')->assertDontSee('Kriyuk Ayam Pedas');
    }

    public function test_karakter_pencarian_sql_dianggap_huruf_biasa(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');

        $this->get('/menu?q=%25')->assertDontSee('Ayam Kriyuk Original')->assertSee('Tidak ada menu yang cocok');
        $this->get('/menu?q=_')->assertDontSee('Ayam Kriyuk Original');
    }

    public function test_pencarian_tanpa_hasil_menampilkan_empty_state_dengan_tombol_hapus_filter(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');

        $this->get('/menu?kategori=ayam-goreng&q=sushi')
            ->assertSee('Tidak ada menu yang cocok')
            ->assertSee('Lihat semua menu')
            ->assertSee('Hapus filter')
            ->assertSee('0');
    }

    public function test_katalog_kosong_tanpa_filter_menampilkan_pesan_menu_belum_tersedia(): void
    {
        $this->get('/menu')->assertSee('Menu belum tersedia')->assertDontSee('Hapus filter');
    }

    public function test_pencarian_berupa_array_tidak_merusak_halaman(): void
    {
        $this->get('/menu?q[]=a&urutan[]=termurah')->assertOk();
    }

    // ---- urutan --------------------------------------------------------------------------------

    public function test_urutan_populer_mendahulukan_menu_populer_dan_tersedia(): void
    {
        $this->menu($this->ayam, 'Aaa Biasa');
        $this->menu($this->ayam, 'Bbb Populer', 20000, ['populer' => true]);
        $this->menu($this->ayam, 'Ccc Populer Habis', 20000, ['populer' => true, 'tersedia' => false]);

        $this->get('/menu')->assertSeeInOrder(['Bbb Populer', 'Aaa Biasa', 'Ccc Populer Habis']);
    }

    public function test_urutan_harga_termurah_dan_termahal_dengan_menu_habis_di_belakang(): void
    {
        $this->menu($this->ayam, 'Murah', 10000);
        $this->menu($this->ayam, 'Tengah', 30000);
        $this->menu($this->ayam, 'Mahal', 60000);
        $this->menu($this->ayam, 'Habis Termurah', 5000, ['tersedia' => false]);

        $this->get('/menu?urutan=termurah')->assertSeeInOrder(['Murah', 'Tengah', 'Mahal', 'Habis Termurah']);
        $this->get('/menu?urutan=termahal')->assertSeeInOrder(['Mahal', 'Tengah', 'Murah', 'Habis Termurah']);
    }

    public function test_urutan_tidak_dikenal_dianggap_populer_dan_opsi_terpilih_tampil(): void
    {
        $this->menu($this->ayam, 'Aaa Biasa');
        $this->menu($this->ayam, 'Bbb Populer', 20000, ['populer' => true]);

        $this->get('/menu?urutan=acak')->assertSeeInOrder(['Bbb Populer', 'Aaa Biasa']);
        $this->assertMatchesRegularExpression('~<option value="termahal" selected>~', $this->get('/menu?urutan=termahal')->getContent());
    }

    // ---- kartu menu ----------------------------------------------------------------------------

    public function test_menu_habis_ditandai_redup_dengan_label_habis_dan_tombol_nonaktif(): void
    {
        $this->menu($this->ayam, 'Ayam Tersedia');
        $habis = $this->menu($this->ayam, 'Ayam Kehabisan', 20000, ['tersedia' => false]);

        $html = $this->get('/menu')->assertSee('Habis')->getContent();

        // Satu label Habis di kartu menu yang habis, ditambah satu di template modal (x-show, tersembunyi sampai dibutuhkan).
        $this->assertSame(2, substr_count($html, '>Habis</span>'));

        // Tombol Tambah untuk menu habis nonaktif; untuk menu tersedia aktif.
        $this->assertMatchesRegularExpression('~data-menu-id="'.$habis->id.'"[^>]*disabled~', $html);
        $this->assertDoesNotMatchRegularExpression('~data-menu-nama="Ayam Tersedia"[^>]*disabled~', $html);
    }

    public function test_tombol_tambah_membawa_atribut_data_untuk_keranjang(): void
    {
        $menu = $this->menu($this->burger, 'Kriyuk Burger Pedas', 26000);

        $this->get('/menu')
            ->assertSee('data-aksi="tambah-keranjang"', false)
            ->assertSee('data-menu-id="'.$menu->id.'"', false)
            ->assertSee('data-menu-nama="Kriyuk Burger Pedas"', false)
            ->assertSee('data-menu-harga="26000"', false)
            ->assertSee('aria-label="Tambah Kriyuk Burger Pedas ke keranjang"', false);
    }

    public function test_badge_populer_hanya_untuk_menu_populer(): void
    {
        // Template modal selalu memuat satu badge Populer (x-show); badge di kartu hanya untuk menu populer.
        $this->menu($this->ayam, 'Ayam Biasa');
        $this->assertSame(1, substr_count($this->get('/menu')->getContent(), '>Populer</span>'));

        $this->menu($this->ayam, 'Ayam Favorit', 20000, ['populer' => true]);
        $this->assertSame(2, substr_count($this->get('/menu')->getContent(), '>Populer</span>'));
    }

    public function test_harga_ditampilkan_dengan_angka_tabular(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original', 28000);

        // Harga kartu memakai utility harga-besar (font display + font-variant-numeric: tabular-nums, lihat app.css).
        $this->get('/menu')
            ->assertSee('Rp 28.000')
            ->assertSee('<span class="harga-besar text-xl">Rp 28.000</span>', false);
        $this->assertStringContainsString('tabular-nums', file_get_contents(resource_path('css/app.css')));
    }

    public function test_deskripsi_dipotong_dua_baris(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original', 28000, ['deskripsi' => 'Dua potong ayam goreng tepung dengan bumbu original.']);

        $this->get('/menu')->assertSee('line-clamp-2', false)->assertSee('Dua potong ayam goreng tepung dengan bumbu original.');
    }

    public function test_foto_dimuat_malas_dengan_alt_nama_atau_placeholder_bila_tidak_ada(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menu/ada.jpg', 'x');
        $this->menu($this->ayam, 'Ada Foto', 20000, ['gambar' => 'menu/ada.jpg']);
        $this->menu($this->ayam, 'Tanpa Foto', 20000, ['gambar' => 'menu/tidak-ada.jpg']);

        $this->get('/menu')
            ->assertSee('loading="lazy"', false)
            ->assertSee('alt="Ada Foto"', false)
            ->assertSee('object-cover', false)
            ->assertSee('aria-label="Foto Tanpa Foto belum tersedia"', false);
    }

    // ---- detail (modal) ------------------------------------------------------------------------

    public function test_modal_detail_ada_dan_judul_kartu_membukanya_dengan_data_lengkap(): void
    {
        $this->menu($this->burger, 'Kriyuk Burger Pedas', 26000, ['deskripsi' => 'Roti burger dengan fillet ayam goreng tepung dan saus sambal.']);

        $html = $this->get('/menu')
            ->assertSee('aria-labelledby="modal-detail-menu-judul"', false)
            ->assertSee('modal-buka&#039;, &#039;detail-menu&#039;', false)
            ->getContent();

        // Data modal (JSON di dalam atribut) memuat nama, deskripsi lengkap, dan harga terformat.
        $this->assertStringContainsString('Roti burger dengan fillet ayam goreng tepung dan saus sambal.', $html);
        $this->assertStringContainsString('Rp 26.000', $html);
    }

    // ---- pagination ----------------------------------------------------------------------------

    public function test_pagination_12_per_halaman_dan_filter_ikut_terbawa(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->menu($this->ayam, sprintf('Ayam Seri %02d', $i), 10000 + $i * 1000);
        }
        $this->menu($this->burger, 'Burger Tunggal');

        $halaman1 = $this->get('/menu?kategori=ayam-goreng&q=Seri&urutan=termurah')
            ->assertSee('Ayam Seri 01')->assertSee('Ayam Seri 12')->assertDontSee('Ayam Seri 13')
            ->assertSee('15');
        $this->assertStringContainsString('menu ditemukan di Ayam goreng', $this->teks('/menu?kategori=ayam-goreng&q=Seri&urutan=termurah'));

        // Tautan halaman berikutnya membawa kategori, pencarian, dan urutan.
        $html = $halaman1->getContent();
        $this->assertMatchesRegularExpression('~href="[^"]*page=2[^"]*"~', $html);
        $this->assertStringContainsString('kategori=ayam-goreng', $html);
        $this->assertStringContainsString('q=Seri', $html);
        $this->assertStringContainsString('urutan=termurah', $html);

        $this->get('/menu?kategori=ayam-goreng&q=Seri&urutan=termurah&page=2')
            ->assertSee('Ayam Seri 13')->assertSee('Ayam Seri 15')->assertDontSee('Ayam Seri 01');
    }

    public function test_halaman_melewati_batas_dialihkan_ke_halaman_terakhir(): void
    {
        $this->menu($this->ayam, 'Satu-satunya');

        $this->get('/menu?q=Satu&page=9')->assertRedirect(route('menu', ['q' => 'Satu', 'page' => 1]));
    }

    // ---- performa ------------------------------------------------------------------------------

    public function test_jumlah_query_tetap_walau_menu_bertambah_dan_tanpa_lazy_loading(): void
    {
        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/menu')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->menu($this->ayam, 'Satu');
        $sedikit = $hitung();

        for ($i = 0; $i < 10; $i++) {
            $this->menu($i % 2 ? $this->ayam : $this->burger, "Menu Tambahan {$i}");
        }
        $banyak = $hitung();

        // Halaman: kategori, hitung total, menu, kategori milik menu (eager). Layout (Langkah R1) menambah tiga query tetap
        // untuk navigasi: kategori mega-menu, satu foto per kategori, dan pengumuman terbaru. preventLazyLoading aktif di
        // test, jadi N+1 akan melempar exception sebelum sampai di sini.
        $this->assertSame($sedikit, $banyak);
        $this->assertLessThanOrEqual(8, $banyak);
    }

    public function test_pelanggan_yang_login_juga_bisa_membuka_katalog(): void
    {
        $this->menu($this->ayam, 'Ayam Kriyuk Original');

        $this->actingAs(User::factory()->create())->get('/menu')->assertOk()->assertSee('Ayam Kriyuk Original');
    }
}
