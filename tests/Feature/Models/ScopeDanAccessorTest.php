<?php

namespace Tests\Feature\Models;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\Menu;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScopeDanAccessorTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_tersedia_hanya_menu_yang_bisa_dipesan(): void
    {
        Menu::factory()->create(['nama' => 'Ada']);
        Menu::factory()->habis()->create(['nama' => 'Habis']);

        $this->assertSame(['Ada'], Menu::tersedia()->pluck('nama')->all());
    }

    public function test_scope_terbit_mengabaikan_draf_dan_yang_dijadwalkan(): void
    {
        Pengumuman::factory()->create(['judul' => 'Sudah terbit']);
        Pengumuman::factory()->draf()->create(['judul' => 'Masih draf']);
        Pengumuman::factory()->create(['judul' => 'Terjadwal', 'diterbitkan_pada' => now()->addDay()]);

        $this->assertSame(['Sudah terbit'], Pengumuman::terbit()->pluck('judul')->all());
    }

    public function test_menu_gambar_url_null_bila_file_tidak_ada(): void
    {
        Storage::fake('public');

        $tanpaGambar = Menu::factory()->create(['gambar' => null]);
        $fileHilang = Menu::factory()->create(['gambar' => 'menu/tidak-ada.jpg']);

        $this->assertNull($tanpaGambar->gambar_url);
        $this->assertNull($fileHilang->gambar_url);
    }

    public function test_menu_gambar_url_terisi_bila_file_ada(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menu/ayam.jpg', 'isi');

        $menu = Menu::factory()->create(['gambar' => 'menu/ayam.jpg']);

        $this->assertStringEndsWith('menu/ayam.jpg', $menu->gambar_url);
    }

    public function test_pengumuman_video_src_dari_youtube_memakai_domain_nocookie(): void
    {
        $tautan = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ',
        ];

        foreach ($tautan as $url) {
            $p = Pengumuman::factory()->make(['video_url' => $url]);

            $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $p->video_src, $url);
        }
    }

    public function test_pengumuman_video_src_menolak_tautan_selain_youtube(): void
    {
        $p = Pengumuman::factory()->make(['video_url' => 'https://contoh.com/video.mp4']);
        $berbahaya = Pengumuman::factory()->make(['video_url' => 'javascript:alert(1)']);

        $this->assertNull($p->video_src);
        $this->assertNull($berbahaya->video_src);
    }

    public function test_pengumuman_video_src_memakai_file_unggahan_bila_tidak_ada_youtube(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('pengumuman/promo.mp4', 'isi');

        $p = Pengumuman::factory()->make(['video' => 'pengumuman/promo.mp4']);

        $this->assertStringEndsWith('pengumuman/promo.mp4', $p->video_src);
    }

    public function test_pengumuman_gambar_url_null_bila_file_tidak_ada(): void
    {
        Storage::fake('public');

        $this->assertNull(Pengumuman::factory()->make(['gambar' => 'pengumuman/hilang.jpg'])->gambar_url);
    }

    public function test_is_admin_dan_akun_diterima(): void
    {
        $admin = User::factory()->admin()->create();
        $pelanggan = User::factory()->create();
        $menunggu = User::factory()->menunggu()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($pelanggan->isAdmin());

        $this->assertTrue($pelanggan->akunDiterima());
        $this->assertFalse($menunggu->akunDiterima());
        $this->assertFalse(User::factory()->ditolak()->create()->akunDiterima());
    }

    public function test_user_baru_dari_form_tidak_bisa_menjadikan_dirinya_admin(): void
    {
        $user = User::create([
            'name' => 'Penyusup',
            'email' => 'penyusup@contoh.com',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'role' => 'admin',
            'status_akun' => 'diterima',
        ])->fresh();

        // role dan status_akun tidak ada di fillable, jadi nilai dari form diabaikan; yang berlaku default database.
        $this->assertSame(Role::Pelanggan, $user->role);
        $this->assertSame(StatusAkun::Menunggu, $user->status_akun);
        $this->assertFalse($user->isAdmin());
    }
}
