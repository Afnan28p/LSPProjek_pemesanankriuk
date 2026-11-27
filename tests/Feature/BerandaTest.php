<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BerandaTest extends TestCase
{
    use RefreshDatabase;

    /** File media sementara yang dibuat test; hanya yang dibuat test ini yang dihapus (tidak menyentuh file milik pemilik proyek). */
    private array $fileSementara = [];

    protected function tearDown(): void
    {
        foreach ($this->fileSementara as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    private function taruMedia(string $relatif): void
    {
        $path = public_path($relatif);

        if (is_file($path)) {
            $this->markTestSkipped("{$relatif} sudah ada (milik pemilik proyek); test ini tidak menimpanya.");
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, 'isi-uji');
        $this->fileSementara[] = $path;
    }

    // ---- isi ----------------------------------------------------------------------------------

    public function test_hero_menampilkan_headline_subjudul_dan_dua_tombol(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ayam kriyuk, panas dari dapur.')
            ->assertSee('10.00 - 22.00 WIB')
            ->assertSee('siap dalam 15 menit')
            ->assertSee('Lihat menu')
            ->assertSee('Cek status pesanan')
            ->assertSee('href="'.route('menu').'"', false)
            ->assertSee('href="'.url('/pesanan').'"', false);
    }

    public function test_strip_kategori_menautkan_ke_menu_dengan_parameter_kategori(): void
    {
        Kategori::factory()->create(['nama' => 'Ayam goreng', 'urutan' => 2]);
        Kategori::factory()->create(['nama' => 'Burger', 'urutan' => 1]);

        $this->get('/')
            ->assertSee('Semua menu')
            ->assertSeeInOrder(['Burger', 'Ayam goreng'])
            ->assertSee('href="'.route('menu', ['kategori' => 'burger']).'"', false)
            ->assertSee('/menu?kategori=ayam-goreng', false);
    }

    public function test_menu_populer_hanya_menampilkan_yang_populer_dan_tersedia(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Burger']);
        Menu::factory()->populer()->for($kategori)->create(['nama' => 'Kriyuk Burger Pedas', 'harga' => 26000]);
        Menu::factory()->populer()->habis()->for($kategori)->create(['nama' => 'Burger Habis']);
        Menu::factory()->for($kategori)->create(['nama' => 'Burger Biasa Saja']);
        Menu::factory()->populer()->for($kategori)->create(['nama' => 'Burger Dihapus'])->delete();

        $this->get('/')
            ->assertSee('Menu favorit')
            ->assertSee('Kriyuk Burger Pedas')
            ->assertSee('Rp 26.000')
            ->assertSee('Burger')
            ->assertDontSee('Burger Habis')
            ->assertDontSee('Burger Biasa Saja')
            ->assertDontSee('Burger Dihapus')
            ->assertSee('aria-label="Tambah Kriyuk Burger Pedas ke keranjang"', false);
    }

    public function test_jumlah_menu_populer_tampil_sebagai_sup_dan_dibatasi_enam(): void
    {
        Menu::factory()->populer()->count(8)->create();

        $html = $this->get('/')->getContent();

        $this->assertSame(6, substr_count($html, 'data-aksi="tambah-keranjang"'));
        $this->assertMatchesRegularExpression('~Menu favorit\s*<sup[^>]*>\s*6\s*</sup>~', $html);
    }

    public function test_tanpa_menu_populer_menampilkan_empty_state(): void
    {
        $this->get('/')->assertSee('Belum ada menu populer');
    }

    public function test_gambar_menu_dipakai_bila_ada_dan_placeholder_bila_tidak(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menu/ada.jpg', 'x');
        Menu::factory()->populer()->create(['nama' => 'Ada Foto', 'gambar' => 'menu/ada.jpg']);
        Menu::factory()->populer()->create(['nama' => 'Tanpa Foto', 'gambar' => 'menu/tidak-ada.jpg']);

        $this->get('/')
            ->assertSee('menu/ada.jpg', false)
            ->assertSee('alt="Ada Foto"', false)
            ->assertSee('aria-label="Foto Tanpa Foto belum tersedia"', false)
            ->assertDontSee('menu/tidak-ada.jpg', false);
    }

    public function test_pengumuman_terbaru_tiga_yang_terbit_saja_dari_yang_terbaru(): void
    {
        Pengumuman::factory()->create(['judul' => 'Pengumuman Tertua', 'diterbitkan_pada' => now()->subDays(10)]);
        Pengumuman::factory()->create(['judul' => 'Pengumuman Ketiga', 'diterbitkan_pada' => now()->subDays(3)]);
        Pengumuman::factory()->create(['judul' => 'Pengumuman Kedua', 'diterbitkan_pada' => now()->subDays(2)]);
        Pengumuman::factory()->create(['judul' => 'Pengumuman Terbaru', 'diterbitkan_pada' => now()->subDay()]);
        Pengumuman::factory()->draf()->create(['judul' => 'Pengumuman Draf']);
        Pengumuman::factory()->create(['judul' => 'Pengumuman Terjadwal', 'diterbitkan_pada' => now()->addDay()]);

        $this->get('/')
            ->assertSee('Promo menarik')
            ->assertSeeInOrder(['Pengumuman Terbaru', 'Pengumuman Kedua', 'Pengumuman Ketiga'])
            ->assertDontSee('Pengumuman Tertua')
            ->assertDontSee('Pengumuman Draf')
            ->assertDontSee('Pengumuman Terjadwal')
            ->assertSee('/pengumuman/pengumuman-terbaru', false);
    }

    public function test_tanpa_pengumuman_menampilkan_empty_state(): void
    {
        $this->get('/')->assertSee('Belum ada pengumuman');
    }

    public function test_cara_pesan_punya_empat_langkah_bernomor_sesuai_alur_nyata(): void
    {
        $html = $this->get('/')->assertSee('Cara pesan')->getContent();

        $this->assertSame(4, substr_count($html, 'class="langkah-pesan '));

        $this->get('/')->assertSeeInOrder([
            'Pilih menu', 'Kirim pesanan', 'Admin mengonfirmasi', 'Bayar dan unggah bukti',
        ]);
    }

    public function test_ajakan_daftar_hanya_untuk_tamu(): void
    {
        $this->get('/')->assertSee('Belum punya akun?')->assertSee(route('daftar'), false);

        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('Belum punya akun?');
    }

    public function test_urutan_section_mengikuti_rancangan_beranda(): void
    {
        $this->get('/')->assertSeeInOrder([
            'aria-label="Promo Desember"', 'aria-roledescription="carousel"', 'Promo menarik', 'Menu favorit', 'Mau makan apa hari ini?', 'Cara pesan',
            'Pesan dari meja atau bawa pulang, tanpa antre.', 'Datang langsung ke Kriyuk',
        ], false);
    }

    public function test_banner_promo_di_awal_beranda_dengan_alt_berisi_teks_gambar(): void
    {
        $this->get('/')
            ->assertSee('images/promo/promo-desember-800.webp', false)
            ->assertSee('images/promo/promo-desember-1600.jpg', false)
            ->assertSee('alt="Promo Kriyuk: diskon 25% sampai Rp30.000', false);

        $this->assertFileExists(public_path('images/promo/promo-desember-1600.jpg'));
    }

    public function test_carousel_punya_label_slide_tombol_dan_titik(): void
    {
        $html = $this->get('/')->getContent();

        // Tanpa pengumuman bergambar dan tanpa menu populer: slide merek (maskot) + slide dapur + slide cara bayar.
        $this->assertSame(3, substr_count($html, 'aria-roledescription="slide"'));
        $this->assertStringContainsString('aria-label="1 dari 3"', $html);
        $this->assertStringContainsString('images/brand/kriyuk-maskot.webp', $html);
        $this->assertStringContainsString('aria-label="Slide sebelumnya"', $html);
        $this->assertStringContainsString('aria-label="Slide berikutnya"', $html);
        $this->assertStringContainsString('aria-label="Ke slide 2"', $html);
    }

    public function test_popup_promo_kunjungan_pertama_tidak_untuk_admin(): void
    {
        Pengumuman::factory()->create(['judul' => 'Promo Sundae Akhir Pekan']);

        $this->get('/')->assertSee('promo-pertama', false)->assertSee('Lihat promo');
        $this->actingAs(User::factory()->create())->get('/')->assertSee('promo-pertama', false);
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertDontSee('promo-pertama', false);
    }

    // ---- video hero ---------------------------------------------------------------------------

    public function test_tanpa_file_media_beranda_tetap_terbuka_dengan_placeholder(): void
    {
        if (is_file(public_path('videos/hero.mp4')) || is_file(public_path('images/hero-poster.jpg'))) {
            $this->markTestSkipped('File media hero sudah diletakkan pemilik proyek.');
        }

        $this->get('/')
            ->assertOk()
            ->assertDontSee('<video', false)
            ->assertSee('aria-label="Foto Kriyuk belum tersedia"', false);
    }

    public function test_hanya_poster_menampilkan_gambar_bukan_video(): void
    {
        $this->taruMedia('images/hero-poster.jpg');
        if (is_file(public_path('videos/hero.mp4'))) {
            $this->markTestSkipped('hero.mp4 sudah ada.');
        }

        $this->get('/')
            ->assertSee('images/hero-poster.jpg', false)
            ->assertSee('alt="Ayam goreng kriyuk yang baru diangkat dari wajan"', false)
            ->assertDontSee('<video', false);
    }

    public function test_video_hero_memakai_atribut_yang_benar_dan_tombol_jeda(): void
    {
        $this->taruMedia('videos/hero.mp4');
        $this->taruMedia('images/hero-poster.jpg');

        $this->get('/')
            ->assertSee('<video', false)
            ->assertSee('autoplay', false)->assertSee(' muted', false)->assertSee(' loop', false)
            ->assertSee('playsinline', false)
            ->assertSee('preload="metadata"', false)
            ->assertSee('poster="', false)
            ->assertSee('videos/hero.mp4', false)
            ->assertSee('aria-label="Jeda video"', false)
            ->assertSee("main ? 'Jeda video' : 'Putar video'", false);
    }

    // ---- performa -----------------------------------------------------------------------------

    public function test_jumlah_query_tetap_walau_data_bertambah_dan_tanpa_lazy_loading(): void
    {
        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/')->assertOk();

            return count(DB::getQueryLog());
        };

        Menu::factory()->populer()->create();
        Pengumuman::factory()->create();
        $sedikit = $hitung();

        Menu::factory()->populer()->count(5)->create();
        Kategori::factory()->count(4)->create();
        Pengumuman::factory()->count(5)->create();
        $banyak = $hitung();

        // kategori, menu populer, kategori milik menu (eager), pengumuman = 4. preventLazyLoading aktif di
        // lingkungan test, jadi N+1 akan melempar exception sebelum sampai ke sini.
        $this->assertSame($sedikit, $banyak);
        $this->assertLessThanOrEqual(5, $banyak);
    }
}
