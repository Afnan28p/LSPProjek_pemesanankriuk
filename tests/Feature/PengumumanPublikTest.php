<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengumumanPublikTest extends TestCase
{
    use RefreshDatabase;

    private function terbit(string $judul, $waktu = null, array $atribut = []): Pengumuman
    {
        return Pengumuman::factory()->create($atribut + ['judul' => $judul, 'diterbitkan_pada' => $waktu ?? now()->subHour()]);
    }

    // ---- daftar --------------------------------------------------------------------------------

    public function test_daftar_bisa_dibuka_tamu_dan_menampilkan_yang_terbit(): void
    {
        $p = $this->terbit('Menu baru Sundae', null, ['ringkasan' => 'Sundae kini tersedia di semua gerai.']);

        $this->get('/pengumuman')
            ->assertOk()
            ->assertSee('Pengumuman')
            ->assertSee('Menu baru Sundae')
            ->assertSee('Sundae kini tersedia di semua gerai.')
            ->assertSee(route('pengumuman.show', $p->slug), false)
            ->assertSee($p->diterbitkan_pada->translatedFormat('d F Y'));
    }

    public function test_draf_dan_yang_terjadwal_tidak_tampil_di_daftar(): void
    {
        $this->terbit('Sudah Terbit');
        Pengumuman::factory()->draf()->create(['judul' => 'Masih Draf']);
        $this->terbit('Terjadwal Besok', now()->addDay());

        $this->get('/pengumuman')
            ->assertSee('Sudah Terbit')
            ->assertDontSee('Masih Draf')
            ->assertDontSee('Terjadwal Besok');
    }

    public function test_urutan_terbaru_dulu(): void
    {
        $this->terbit('Pengumuman Tertua', now()->subDays(10));
        $this->terbit('Pengumuman Terbaru', now()->subHour());
        $this->terbit('Pengumuman Tengah', now()->subDays(3));

        $this->get('/pengumuman')->assertSeeInOrder(['Pengumuman Terbaru', 'Pengumuman Tengah', 'Pengumuman Tertua']);
    }

    public function test_daftar_dipaginasi(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $this->terbit("Judul nomor {$i}", now()->subDays(20 - $i));
        }

        // 6 per halaman: yang terbaru (nomor 8 sampai 3) di halaman 1, sisanya (2 dan 1) di halaman 2.
        $this->get('/pengumuman')->assertSee('Judul nomor 8')->assertSee('Judul nomor 3')->assertDontSee('Judul nomor 2')->assertSee('page=2', false);
        $this->get('/pengumuman?page=2')->assertSee('Judul nomor 2')->assertSee('Judul nomor 1')->assertDontSee('Judul nomor 8');
    }

    public function test_thumbnail_gambar_atau_placeholder(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pengumuman/foto.jpg', 'x');

        $this->terbit('Dengan Gambar', now()->subHour(), ['gambar' => 'pengumuman/foto.jpg']);
        $this->terbit('Tanpa Gambar', now()->subHours(2));

        $this->get('/pengumuman')
            ->assertSee('pengumuman/foto.jpg', false)
            ->assertSee('Foto Tanpa Gambar belum tersedia');
    }

    public function test_gambar_bawaan_di_public_images_dan_unggahan_di_storage_sama_sama_terbaca(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pengumuman/unggahan.jpg', 'x');

        $bawaan = $this->terbit('Promo Bawaan', now()->subHour(), ['gambar' => 'images/promo/promo-qris.png']);
        $unggahan = $this->terbit('Promo Unggahan', now()->subHours(2), ['gambar' => 'pengumuman/unggahan.jpg']);
        $hilang = $this->terbit('Promo Berkas Hilang', now()->subHours(3), ['gambar' => 'images/promo/tidak-ada.png']);

        $this->assertSame(asset('images/promo/promo-qris.png'), $bawaan->gambar_url);
        $this->assertStringEndsWith('pengumuman/unggahan.jpg', $unggahan->gambar_url);
        $this->assertNull($hilang->gambar_url);

        // Kartu: gambar dengan alt judul, lazy; berkas hilang memakai pengganti kuning.
        $this->get('/pengumuman')
            ->assertSee('src="'.asset('images/promo/promo-qris.png').'" alt="Promo Bawaan" loading="lazy"', false)
            ->assertSee('Foto Promo Berkas Hilang belum tersedia')
            ->assertDontSee('images/promo/tidak-ada.png', false);
    }

    public function test_empty_state_bila_belum_ada_pengumuman_terbit(): void
    {
        Pengumuman::factory()->draf()->create();

        $this->get('/pengumuman')->assertOk()->assertSee('Belum ada pengumuman');
    }

    public function test_jumlah_query_daftar_tetap_dan_tanpa_lazy_loading(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->terbit("Judul {$i}", now()->subDays($i));
        }

        DB::enableQueryLog();
        $this->get('/pengumuman')->assertOk();
        $sedikit = count(DB::getQueryLog());

        for ($i = 3; $i < 6; $i++) {
            $this->terbit("Judul {$i}", now()->subDays($i));
        }
        DB::flushQueryLog();
        $this->get('/pengumuman')->assertOk();

        $this->assertSame($sedikit, count(DB::getQueryLog()));
    }

    // ---- detail --------------------------------------------------------------------------------

    public function test_pengumuman_terbit_tampil_lengkap_dengan_penulis_dan_tanggal(): void
    {
        $penulis = User::factory()->admin()->create(['name' => 'Admin Kriyuk']);
        $p = $this->terbit('Jam buka libur', now()->subDays(2), [
            'user_id' => $penulis->id,
            'ringkasan' => 'Jadwal buka selama libur.',
            'isi' => "Paragraf pertama.\n\nParagraf kedua.",
        ]);

        $this->get(route('pengumuman.show', $p->slug))
            ->assertOk()
            ->assertSee('Jam buka libur')
            ->assertSee('Admin Kriyuk')
            ->assertSee($p->diterbitkan_pada->translatedFormat('l, d F Y'))
            ->assertSee('Jadwal buka selama libur.')
            ->assertSeeInOrder(['Paragraf pertama.', 'Paragraf kedua.'])
            ->assertSee('<h1', false);
    }

    public function test_draf_menghasilkan_404(): void
    {
        $draf = Pengumuman::factory()->draf()->create(['judul' => 'Rahasia Draf']);

        $this->get(route('pengumuman.show', $draf->slug))->assertNotFound();
    }

    public function test_pengumuman_terjadwal_menghasilkan_404_sampai_waktunya(): void
    {
        $p = $this->terbit('Terjadwal', now()->addHour());

        $this->get(route('pengumuman.show', $p->slug))->assertNotFound();

        $this->travel(2)->hours();

        $this->get(route('pengumuman.show', $p->slug))->assertOk();
    }

    public function test_slug_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->get('/pengumuman/tidak-ada')->assertNotFound();
    }

    public function test_draf_yang_diterbitkan_langsung_bisa_dibuka(): void
    {
        $draf = Pengumuman::factory()->draf()->create(['judul' => 'Akan Terbit']);

        $this->get(route('pengumuman.show', $draf->slug))->assertNotFound();

        $draf->update(['diterbitkan_pada' => now()]);

        $this->get(route('pengumuman.show', $draf->slug))->assertOk()->assertSee('Akan Terbit');
    }

    public function test_detail_tanpa_lazy_loading(): void
    {
        // preventLazyLoading aktif di lingkungan non-produksi: relasi penulis harus dimuat sekali.
        $p = $this->terbit('Cek Lazy');

        $this->get(route('pengumuman.show', $p->slug))->assertOk();
    }

    // ---- keamanan isi --------------------------------------------------------------------------

    public function test_isi_judul_dan_ringkasan_di_escape_dari_xss(): void
    {
        $p = $this->terbit('Judul <script>alert("j")</script>', null, [
            'ringkasan' => 'Ringkas <img src=x onerror=alert(1)>',
            'isi' => "Isi <script>alert('isi')</script>\n\n<b>tebal</b> dan <a href=\"javascript:alert(1)\">tautan</a>",
        ]);

        $respons = $this->get(route('pengumuman.show', $p->slug))->assertOk();

        $respons->assertDontSee('<script>alert', false)
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('<b>tebal</b>', false)
            ->assertDontSee('<a href="javascript:', false)
            ->assertSee('&lt;script&gt;alert(&#039;isi&#039;)&lt;/script&gt;', false)
            ->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false);

        $this->get('/pengumuman')->assertDontSee('<script>alert("j")', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_baris_baru_di_dalam_paragraf_dipertahankan_tanpa_html_mentah(): void
    {
        $p = $this->terbit('Baris', null, ['isi' => "Baris satu\nBaris dua\n\nParagraf lain"]);

        $this->get(route('pengumuman.show', $p->slug))
            ->assertSee('whitespace-pre-line', false)
            ->assertSee("Baris satu\nBaris dua", false);

        $this->assertSame(["Baris satu\nBaris dua", 'Paragraf lain'], $p->paragrafIsi());
    }

    // ---- gambar dan video ----------------------------------------------------------------------

    public function test_embed_youtube_memakai_nocookie_dengan_title_dan_lazy(): void
    {
        $p = $this->terbit('Ada Video', null, ['video_url' => 'https://www.youtube.com/watch?v=jNQXAC9IVRw']);

        $this->get(route('pengumuman.show', $p->slug))
            ->assertSee('<iframe', false)
            ->assertSee('src="https://www.youtube-nocookie.com/embed/jNQXAC9IVRw"', false)
            ->assertSee('title="Video pengumuman: Ada Video"', false)
            ->assertSee('loading="lazy"', false)
            ->assertDontSee('<video', false);
    }

    public function test_tautan_bukan_youtube_tidak_dipasang_di_iframe(): void
    {
        foreach (['https://evil.example.com/embed/jNQXAC9IVRw', 'javascript:alert(1)', 'https://www.youtube.com.evil.com/watch?v=jNQXAC9IVRw'] as $url) {
            $p = $this->terbit('Tautan '.md5($url), null, ['video_url' => $url]);

            $this->get(route('pengumuman.show', $p->slug))->assertOk()->assertDontSee('<iframe', false)->assertDontSee('<video', false);
        }
    }

    public function test_file_video_unggahan_memakai_elemen_video_dengan_controls(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pengumuman/klip.mp4', 'video');
        Storage::disk('public')->put('pengumuman/poster.jpg', 'gambar');

        $p = $this->terbit('Video File', null, ['video' => 'pengumuman/klip.mp4', 'gambar' => 'pengumuman/poster.jpg']);

        $this->get(route('pengumuman.show', $p->slug))
            ->assertSee('<video controls', false)
            ->assertSee('pengumuman/klip.mp4', false)
            ->assertSee('poster=', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_gambar_tampil_dengan_alt_dan_tanpa_gambar_tidak_ada_gambar_kosong(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pengumuman/foto.jpg', 'x');

        $ada = $this->terbit('Ada Foto', null, ['gambar' => 'pengumuman/foto.jpg']);
        $tidak = $this->terbit('Tanpa Foto');

        $this->get(route('pengumuman.show', $ada->slug))->assertSee('pengumuman/foto.jpg', false)->assertSee('alt="Gambar untuk pengumuman Ada Foto"', false);
        $this->get(route('pengumuman.show', $tidak->slug))->assertDontSee('Gambar untuk pengumuman', false);
    }

    public function test_beranda_menaut_ke_halaman_pengumuman(): void
    {
        $p = $this->terbit('Di Beranda');

        $this->get('/')->assertSee(route('pengumuman.show', $p->slug), false)->assertSee(route('pengumuman.index'), false);
    }
}
