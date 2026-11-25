<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeluarDanHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_keluar_mengakhiri_sesi_mengganti_token_dan_menampilkan_toast(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['_token' => 'token-lama', 'keranjang' => ['isi']])
            ->post('/keluar', ['_token' => 'token-lama'])
            ->assertRedirect(route('beranda'))
            ->assertSessionHas('success', 'Kamu sudah keluar.')
            ->assertSessionMissing('keranjang');

        $this->assertGuest();
        $this->assertNotSame('token-lama', session()->token());
    }

    public function test_toast_kamu_sudah_keluar_tampil_di_halaman_tujuan(): void
    {
        $this->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post('/keluar')
            ->assertOk()
            ->assertSee('Kamu sudah keluar.');
    }

    public function test_keluar_hanya_lewat_post(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/keluar')
            ->assertStatus(405);

        $this->assertAuthenticated();
    }

    public function test_tamu_tidak_bisa_memakai_rute_keluar(): void
    {
        $this->post('/keluar')->assertRedirect(route('login'));
    }

    public function test_header_tamu_menampilkan_tombol_masuk_dan_daftar(): void
    {
        $this->get('/menu')
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('daftar'), false)
            ->assertDontSee('Menu akun', false)
            ->assertDontSee('Keluar');
    }

    public function test_header_pelanggan_menampilkan_nama_dan_menu_akun_bukan_tombol_masuk(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@contoh.com']))
            ->get('/menu')
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Menu akun Budi Santoso', false)
            ->assertSee('budi@contoh.com')
            ->assertSee('Pesanan saya')
            ->assertSee('Akun saya')
            ->assertSee('Keluar')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee(route('login'), false)
            ->assertDontSee(route('daftar'), false);
    }

    public function test_header_admin_menampilkan_nama_dan_tombol_keluar_form_post(): void
    {
        $this->actingAs(User::factory()->admin()->create(['name' => 'Admin Kriuk']))
            ->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard (Langkah 26)')
            ->assertSee('Admin Kriuk')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Keluar');
    }

    public function test_dashboard_admin_hanya_untuk_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_daftar_menu_bisa_dibuka_tamu(): void
    {
        $this->get('/menu')->assertOk()->assertSee('Menu (dibuat di Langkah 20)');
    }
}
