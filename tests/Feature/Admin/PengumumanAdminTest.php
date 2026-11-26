<?php

namespace Tests\Feature\Admin;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PengumumanAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Kriyuk']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function data(array $ganti = []): array
    {
        return $ganti + [
            'judul' => 'Menu baru Sundae Stroberi',
            'ringkasan' => 'Sundae Stroberi kini tersedia di semua gerai.',
            'isi' => "Sundae Stroberi berisi es krim vanila.\n\nHarganya Rp 15.000 per cup.",
            'aksi' => 'terbit',
        ];
    }

    /** Berkas MP4 minimal (kotak ftyp) yang dikenali sebagai video/mp4 oleh deteksi isi file. */
    private function mp4(string $nama = 'klip.mp4', int $kb = 100): UploadedFile
    {
        $isi = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", $kb * 1024);

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    private function simpanDenganFile(array $ganti = []): Pengumuman
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data($ganti + [
            'gambar' => UploadedFile::fake()->image('foto.jpg', 400, 300)->size(100),
            'video' => $this->mp4(),
        ]))->assertSessionHasNoErrors();

        return Pengumuman::query()->latest('id')->firstOrFail();
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_tamu_dan_pelanggan_tidak_bisa_mengakses_apa_pun(): void
    {
        $p = Pengumuman::factory()->create();
        $semua = [
            ['get', '/admin/pengumuman'], ['get', '/admin/pengumuman/create'], ['post', '/admin/pengumuman'],
            ['get', "/admin/pengumuman/{$p->id}/edit"], ['put', "/admin/pengumuman/{$p->id}"], ['delete', "/admin/pengumuman/{$p->id}"],
        ];

        foreach ($semua as [$metode, $url]) {
            $this->{$metode}($url, $this->data())->assertRedirect(route('login'));
        }

        $pelanggan = User::factory()->create();
        foreach ($semua as [$metode, $url]) {
            $this->actingAs($pelanggan)->{$metode}($url, $this->data())->assertForbidden();
        }

        $this->assertDatabaseCount('pengumuman', 1);
        $this->assertSame($p->judul, $p->fresh()->judul);
    }

    // ---- daftar --------------------------------------------------------------------------------

    public function test_daftar_menampilkan_badge_terbit_draf_dan_terjadwal(): void
    {
        Pengumuman::factory()->create(['judul' => 'Sudah Terbit']);
        Pengumuman::factory()->draf()->create(['judul' => 'Masih Draf']);
        Pengumuman::factory()->create(['judul' => 'Akan Datang', 'diterbitkan_pada' => now()->addDay()]);

        $this->sebagaiAdmin()->get('/admin/pengumuman')
            ->assertOk()
            ->assertSee('Sudah Terbit')->assertSee('Masih Draf')->assertSee('Akan Datang')
            ->assertSee('Terbit')->assertSee('Draf')->assertSee('Terjadwal')
            ->assertSee('Tambah pengumuman');
    }

    public function test_cari_judul_dan_pagination(): void
    {
        Pengumuman::factory()->create(['judul' => 'Libur akhir tahun']);
        Pengumuman::factory()->create(['judul' => 'Menu baru']);

        $this->sebagaiAdmin()->get('/admin/pengumuman?q=libur')->assertSee('Libur akhir tahun')->assertDontSee('Menu baru');
        $this->get('/admin/pengumuman?q=%25')->assertSee('Tidak ada pengumuman yang cocok');

        Pengumuman::factory()->count(12)->create();
        $this->get('/admin/pengumuman')->assertSee('page=2', false);
        $this->get('/admin/pengumuman?page=9')->assertRedirect(route('admin.pengumuman.index', ['page' => 2]));
    }

    public function test_daftar_jumlah_query_tetap(): void
    {
        Pengumuman::factory()->create();
        DB::enableQueryLog();
        $this->sebagaiAdmin()->get('/admin/pengumuman')->assertOk();
        $awal = count(DB::getQueryLog());

        Pengumuman::factory()->count(5)->create();
        DB::flushQueryLog();
        $this->get('/admin/pengumuman')->assertOk();

        $this->assertSame($awal, count(DB::getQueryLog()));
    }

    // ---- tambah --------------------------------------------------------------------------------

    public function test_form_tambah_dan_ubah_tampil(): void
    {
        $this->sebagaiAdmin()->get('/admin/pengumuman/create')->assertOk()->assertSee('Tambah pengumuman')->assertSee('multipart/form-data', false)->assertSee('Teks biasa');

        $p = Pengumuman::factory()->create(['judul' => 'Judul Lama Sekali']);
        $this->get(route('admin.pengumuman.edit', $p))->assertOk()->assertSee('Judul Lama Sekali')->assertSee('Ubah pengumuman');
    }

    public function test_tambah_pengumuman_terbit_dengan_gambar_dan_video(): void
    {
        Carbon::setTestNow('2026-11-25 10:00:00');

        $p = $this->simpanDenganFile();

        $this->assertSame('Menu baru Sundae Stroberi', $p->judul);
        $this->assertSame('menu-baru-sundae-stroberi', $p->slug);
        $this->assertSame($this->admin->id, $p->user_id);
        $this->assertTrue($p->diterbitkan_pada->equalTo('2026-11-25 10:00:00'));
        $this->assertStringStartsWith('pengumuman/', $p->gambar);
        $this->assertStringStartsWith('pengumuman/', $p->video);
        Storage::disk('public')->assertExists([$p->gambar, $p->video]);
        $this->assertNull($p->video_url);

        $this->get(route('pengumuman.show', $p->slug))->assertOk()->assertSee('<video controls', false);
    }

    public function test_tambah_sebagai_draf_tidak_tampil_untuk_publik(): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['aksi' => 'draf']))
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHas('success', 'Pengumuman "Menu baru Sundae Stroberi" ditambahkan (disimpan sebagai draf).');

        $p = Pengumuman::query()->sole();
        $this->assertNull($p->diterbitkan_pada);
        $this->get(route('pengumuman.show', $p->slug))->assertNotFound();
    }

    public function test_tambah_dengan_tautan_youtube(): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['video_url' => 'https://youtu.be/jNQXAC9IVRw']))->assertSessionHasNoErrors();

        $p = Pengumuman::query()->sole();
        $this->assertSame('https://youtu.be/jNQXAC9IVRw', $p->video_url);
        $this->get(route('pengumuman.show', $p->slug))->assertSee('youtube-nocookie.com/embed/jNQXAC9IVRw', false);
    }

    public function test_isi_html_disimpan_apa_adanya_dan_tampil_ter_escape(): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['isi' => "Teks biasa dengan <script>alert('x')</script> di dalamnya.\n\n<b>tebal</b> tidak diproses."]));

        $p = Pengumuman::query()->sole();
        $this->get(route('pengumuman.show', $p->slug))->assertDontSee('<script>alert', false)->assertSee('&lt;script&gt;', false)->assertDontSee('<b>tebal</b>', false);
    }

    // ---- validasi ------------------------------------------------------------------------------

    public function test_isian_wajib_dan_batas_panjang(): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), [])
            ->assertSessionHasErrors(['judul', 'ringkasan', 'isi', 'aksi']);

        $this->post(route('admin.pengumuman.store'), $this->data(['judul' => 'abc', 'ringkasan' => 'pendek', 'isi' => 'pendek sekali']))
            ->assertSessionHasErrors(['judul', 'ringkasan', 'isi']);

        $this->post(route('admin.pengumuman.store'), $this->data(['judul' => str_repeat('a', 151), 'ringkasan' => str_repeat('a', 256), 'isi' => str_repeat('a', 5001), 'aksi' => 'rahasia']))
            ->assertSessionHasErrors(['judul', 'ringkasan', 'isi', 'aksi']);

        $this->assertDatabaseCount('pengumuman', 0);
    }

    public static function urlYoutubeSah(): array
    {
        return [
            ['https://www.youtube.com/watch?v=jNQXAC9IVRw'],
            ['https://youtube.com/watch?v=jNQXAC9IVRw&t=10s'],
            ['https://m.youtube.com/watch?v=jNQXAC9IVRw'],
            ['https://youtu.be/jNQXAC9IVRw'],
            ['https://www.youtube.com/embed/jNQXAC9IVRw'],
            ['https://www.youtube.com/shorts/jNQXAC9IVRw'],
        ];
    }

    #[DataProvider('urlYoutubeSah')]
    public function test_tautan_youtube_yang_sah_diterima(string $url): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['video_url' => $url]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('pengumuman', 1);
    }

    public static function urlBukanYoutube(): array
    {
        return [
            'domain lain' => ['https://vimeo.com/123456789'],
            'domain menyerupai' => ['https://www.youtube.com.evil.example/watch?v=jNQXAC9IVRw'],
            'subdomain palsu' => ['https://evil.example/youtube.com/watch?v=jNQXAC9IVRw'],
            'skema javascript' => ['javascript:alert(1)'],
            'tanpa skema' => ['www.youtube.com/watch?v=jNQXAC9IVRw'],
            'id video salah' => ['https://www.youtube.com/watch?v=pendek'],
            'teks biasa' => ['bukan tautan'],
            'protokol ftp' => ['ftp://youtube.com/watch?v=jNQXAC9IVRw'],
        ];
    }

    #[DataProvider('urlBukanYoutube')]
    public function test_tautan_bukan_youtube_ditolak(string $url): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['video_url' => $url]))->assertSessionHasErrors('video_url');

        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_gambar_harus_jpg_png_webp_maksimal_2_mb(): void
    {
        $this->sebagaiAdmin();

        $this->post(route('admin.pengumuman.store'), $this->data(['gambar' => UploadedFile::fake()->create('dok.pdf', 50, 'application/pdf')]))
            ->assertSessionHasErrors(['gambar' => 'Gambar harus berupa JPG, PNG, atau WebP.']);
        $this->post(route('admin.pengumuman.store'), $this->data(['gambar' => UploadedFile::fake()->image('besar.jpg')->size(2049)]))
            ->assertSessionHasErrors(['gambar' => 'Ukuran gambar maksimal 2 MB.']);

        foreach (['a.jpg', 'a.png', 'a.webp'] as $nama) {
            $this->post(route('admin.pengumuman.store'), $this->data(['judul' => 'Gambar '.$nama, 'gambar' => UploadedFile::fake()->image($nama)->size(50)]))->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('pengumuman', 3);
    }

    public function test_video_harus_mp4_maksimal_20_mb(): void
    {
        $this->sebagaiAdmin();

        $this->post(route('admin.pengumuman.store'), $this->data(['video' => UploadedFile::fake()->create('klip.avi', 100, 'video/x-msvideo')]))
            ->assertSessionHasErrors(['video' => 'Video harus berupa file MP4.']);
        $this->post(route('admin.pengumuman.store'), $this->data(['video' => $this->mp4('besar.mp4', 20481)]))
            ->assertSessionHasErrors(['video' => 'Ukuran video maksimal 20 MB.']);

        $this->assertDatabaseCount('pengumuman', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_file_video_dan_tautan_youtube_tidak_boleh_bersamaan(): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['video' => $this->mp4(), 'video_url' => 'https://youtu.be/jNQXAC9IVRw']))
            ->assertSessionHasErrors('video_url');

        $this->assertDatabaseCount('pengumuman', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    // ---- ubah ----------------------------------------------------------------------------------

    public function test_ubah_teks_tanpa_menyentuh_file_dan_tanggal_terbit(): void
    {
        $p = $this->simpanDenganFile();
        $terbit = $p->diterbitkan_pada;
        $gambar = $p->gambar;
        $video = $p->video;

        $this->travel(2)->days();
        $this->put(route('admin.pengumuman.update', $p), $this->data(['judul' => 'Judul sudah diubah', 'aksi' => 'terbit']))
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHas('success');

        $p->refresh();
        $this->assertSame('Judul sudah diubah', $p->judul);
        $this->assertSame($gambar, $p->gambar);
        $this->assertSame($video, $p->video);
        $this->assertTrue($p->diterbitkan_pada->equalTo($terbit));
        Storage::disk('public')->assertExists([$gambar, $video]);
    }

    public function test_ganti_gambar_menghapus_file_lama(): void
    {
        $p = $this->simpanDenganFile();
        $lama = $p->gambar;

        $this->put(route('admin.pengumuman.update', $p), $this->data(['gambar' => UploadedFile::fake()->image('baru.png')->size(80)]))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertNotSame($lama, $p->gambar);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($p->gambar);
        $this->assertCount(2, Storage::disk('public')->allFiles()); // gambar baru + video
    }

    public function test_hapus_gambar_dan_video_tanpa_pengganti(): void
    {
        $p = $this->simpanDenganFile();
        [$gambar, $video] = [$p->gambar, $p->video];

        $this->put(route('admin.pengumuman.update', $p), $this->data(['hapus_gambar' => '1', 'hapus_video' => '1']))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertNull($p->gambar);
        $this->assertNull($p->video);
        Storage::disk('public')->assertMissing([$gambar, $video]);
    }

    public function test_ganti_file_video_dengan_tautan_youtube_menghapus_file_lama(): void
    {
        $p = $this->simpanDenganFile();
        $video = $p->video;

        $this->put(route('admin.pengumuman.update', $p), $this->data(['video_url' => 'https://youtu.be/jNQXAC9IVRw']))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertNull($p->video);
        $this->assertSame('https://youtu.be/jNQXAC9IVRw', $p->video_url);
        Storage::disk('public')->assertMissing($video);
    }

    public function test_ganti_tautan_youtube_dengan_file_video(): void
    {
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['video_url' => 'https://youtu.be/jNQXAC9IVRw']));
        $p = Pengumuman::query()->sole();

        $this->put(route('admin.pengumuman.update', $p), $this->data(['video' => $this->mp4()]))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertNull($p->video_url);
        Storage::disk('public')->assertExists($p->video);
    }

    public function test_menerbitkan_draf_dan_menjadikannya_draf_lagi(): void
    {
        Carbon::setTestNow('2026-11-25 10:00:00');
        $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['aksi' => 'draf']));
        $p = Pengumuman::query()->sole();

        $this->put(route('admin.pengumuman.update', $p), $this->data(['aksi' => 'terbit']));
        $this->assertTrue($p->fresh()->diterbitkan_pada->equalTo('2026-11-25 10:00:00'));
        $this->get(route('pengumuman.show', $p->fresh()->slug))->assertOk();

        $this->put(route('admin.pengumuman.update', $p), $this->data(['aksi' => 'draf']));
        $this->assertNull($p->fresh()->diterbitkan_pada);
    }

    public function test_validasi_gagal_saat_ubah_tidak_mengubah_apa_pun_dan_tidak_menghapus_file(): void
    {
        $p = $this->simpanDenganFile();
        $gambar = $p->gambar;

        $this->put(route('admin.pengumuman.update', $p), $this->data(['judul' => 'x', 'gambar' => UploadedFile::fake()->image('baru.jpg')->size(50)]))
            ->assertSessionHasErrors('judul');

        $this->assertSame($gambar, $p->fresh()->gambar);
        Storage::disk('public')->assertExists($gambar);
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_kegagalan_database_saat_ubah_menghapus_file_baru_dan_mempertahankan_yang_lama(): void
    {
        $p = $this->simpanDenganFile();
        $lama = $p->gambar;

        Pengumuman::updating(fn () => throw new RuntimeException('gagal menyimpan'));
        try {
            $this->put(route('admin.pengumuman.update', $p), $this->data(['gambar' => UploadedFile::fake()->image('baru.jpg')->size(50)]))->assertStatus(500);
        } finally {
            Pengumuman::flushEventListeners();
        }

        Storage::disk('public')->assertExists($lama);
        $this->assertCount(2, Storage::disk('public')->allFiles());
        $this->assertSame($lama, $p->fresh()->gambar);
    }

    public function test_kegagalan_database_saat_tambah_menghapus_file_yang_sudah_tersimpan(): void
    {
        Pengumuman::creating(fn () => throw new RuntimeException('gagal'));
        try {
            $this->sebagaiAdmin()->post(route('admin.pengumuman.store'), $this->data(['gambar' => UploadedFile::fake()->image('a.jpg')->size(50)]))->assertStatus(500);
        } finally {
            Pengumuman::flushEventListeners();
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('pengumuman', 0);
    }

    // ---- hapus ---------------------------------------------------------------------------------

    public function test_hapus_menghapus_pengumuman_dan_file_gambar_serta_videonya(): void
    {
        $p = $this->simpanDenganFile();
        [$gambar, $video] = [$p->gambar, $p->video];
        $lain = Pengumuman::factory()->create();

        $this->delete(route('admin.pengumuman.destroy', $p))
            ->assertRedirect(route('admin.pengumuman.index'))
            ->assertSessionHas('success', 'Pengumuman "Menu baru Sundae Stroberi" dihapus.');

        $this->assertDatabaseMissing('pengumuman', ['id' => $p->id]);
        $this->assertDatabaseHas('pengumuman', ['id' => $lain->id]);
        Storage::disk('public')->assertMissing([$gambar, $video]);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_modal_hapus_menyebut_judul(): void
    {
        $p = Pengumuman::factory()->create(['judul' => 'Judul Yang Akan Dihapus']);

        $this->sebagaiAdmin()->get('/admin/pengumuman')
            ->assertSee('Hapus pengumuman ini?')->assertSee('Judul Yang Akan Dihapus')->assertSee(route('admin.pengumuman.destroy', $p), false)
            ->assertSee('beserta gambar dan videonya');
    }

    public function test_hapus_pengumuman_yang_tidak_ada_404(): void
    {
        $this->sebagaiAdmin()->delete('/admin/pengumuman/99999')->assertNotFound();
    }
}
