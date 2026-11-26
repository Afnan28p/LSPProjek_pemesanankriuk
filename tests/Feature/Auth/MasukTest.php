<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MasukTest extends TestCase
{
    use RefreshDatabase;

    private function pelanggan(array $atribut = []): User
    {
        return User::factory()->create($atribut + ['email' => 'budi@contoh.com', 'name' => 'Budi Santoso']);
    }

    private function masuk(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/masuk', $data + ['email' => 'budi@contoh.com', 'password' => 'password']);
    }

    public function test_halaman_masuk_tampil(): void
    {
        $this->get('/masuk')
            ->assertOk()
            ->assertSee('Masuk ke akun Kriyuk')
            ->assertSee('Ingat saya di perangkat ini')
            ->assertSee('Tampilkan kata sandi', false);
    }

    public function test_pelanggan_diterima_bisa_masuk_dan_diarahkan_ke_menu(): void
    {
        $user = $this->pelanggan();

        $this->masuk()->assertRedirect(route('menu'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_diarahkan_ke_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@contoh.com']);

        $this->masuk(['email' => 'admin@contoh.com'])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_pelanggan_kembali_ke_halaman_yang_tadi_dituju(): void
    {
        Route::middleware('auth')->get('/_uji-terproteksi', fn () => 'rahasia');
        $this->pelanggan();

        // Tamu membuka halaman terproteksi: dialihkan ke /masuk dan tujuannya diingat.
        $this->get('/_uji-terproteksi')->assertRedirect(route('login'));

        $this->masuk()->assertRedirect(url('/_uji-terproteksi'));
    }

    public function test_admin_selalu_ke_dashboard_walau_ada_tujuan_tersimpan(): void
    {
        User::factory()->admin()->create(['email' => 'admin@contoh.com']);

        $this->withSession(['url.intended' => url('/menu')])
            ->masuk(['email' => 'admin@contoh.com'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('url.intended');
    }

    public function test_id_sesi_diganti_setelah_login(): void
    {
        $this->pelanggan();
        $this->startSession();
        $idLama = $this->app['session']->getId();

        $this->masuk();

        $this->assertNotSame($idLama, $this->app['session']->getId());
    }

    public function test_email_tidak_peka_huruf_besar_dan_spasi(): void
    {
        $user = $this->pelanggan();

        $this->masuk(['email' => '  BUDI@Contoh.com '])->assertRedirect(route('menu'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_kata_sandi_salah_ditolak_dengan_pesan_indonesia(): void
    {
        $this->pelanggan();

        $this->from('/masuk')
            ->masuk(['password' => 'salah-sekali'])
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai dengan data kami.']);

        $this->assertGuest();
    }

    public function test_email_tidak_terdaftar_mendapat_pesan_yang_sama_dengan_kata_sandi_salah(): void
    {
        $this->pelanggan();

        $this->masuk(['email' => 'tidak-ada@contoh.com'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai dengan data kami.']);

        $this->assertGuest();
    }

    public function test_email_dan_kata_sandi_wajib_diisi(): void
    {
        $this->post('/masuk', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_akun_menunggu_tidak_login_dan_diberi_pesan_sesuai_status(): void
    {
        $this->pelanggan(['status_akun' => 'menunggu']);

        $respons = $this->from('/masuk')->masuk()
            ->assertRedirect('/masuk')
            ->assertSessionHasErrors(['akun' => 'Akunmu masih menunggu verifikasi admin, jadi belum bisa dipakai untuk masuk.']);

        $this->assertGuest();
        // Tidak ada cookie "ingat saya" yang bocor untuk akun yang belum diterima.
        $this->assertNull($respons->getCookie(Auth::guard()->getRecallerName()));
    }

    public function test_akun_ditolak_tidak_login_dan_diberi_pesan_sesuai_status(): void
    {
        $this->pelanggan(['status_akun' => 'ditolak']);

        $this->from('/masuk')->masuk(['ingat' => '1'])
            ->assertSessionHasErrors(['akun' => 'Pendaftaran akunmu ditolak, jadi akun ini tidak bisa dipakai untuk masuk.']);

        $this->assertGuest();
    }

    public function test_pesan_akun_belum_diterima_menyertakan_tautan_ke_status_pendaftaran(): void
    {
        $this->pelanggan(['status_akun' => 'menunggu']);

        $this->followingRedirects()
            ->masuk()
            ->assertSee('masih menunggu verifikasi admin')
            ->assertSee('Cek status pendaftaran')
            ->assertSee(route('status-pendaftaran'), false)
            ->assertSee('value="budi@contoh.com"', false);
    }

    public function test_ingat_saya_membuat_cookie_ingat_hanya_bila_dicentang(): void
    {
        $this->pelanggan();
        $nama = Auth::guard()->getRecallerName();

        $this->assertNull($this->masuk()->getCookie($nama));

        Auth::logout();

        $this->assertNotNull($this->masuk(['ingat' => '1'])->getCookie($nama));
    }

    public function test_dibatasi_5_kali_gagal_per_menit_dan_pesan_menyebut_sisa_detik(): void
    {
        $this->pelanggan();

        for ($i = 1; $i <= 5; $i++) {
            $this->masuk(['password' => 'salah'])
                ->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai dengan data kami.']);
        }

        // Percobaan ke-6 diblokir, walau kata sandinya benar. Tanpa from(): tidak ada header Referer sama sekali,
        // dan pengguna tetap harus kembali ke halaman masuk.
        $this->followingRedirects()
            ->masuk(['password' => 'password'])
            ->assertSee('Terlalu banyak percobaan masuk')
            ->assertSee('detik');

        $this->assertGuest();
    }

    public function test_pembatasan_berlaku_per_email_bukan_untuk_semua_email(): void
    {
        $this->pelanggan();
        User::factory()->create(['email' => 'sari@contoh.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->masuk(['password' => 'salah']);
        }

        $this->masuk(['email' => 'sari@contoh.com'])->assertRedirect(route('menu'));
    }

    public function test_pembatasan_berlaku_per_alamat_ip(): void
    {
        $this->pelanggan();

        for ($i = 0; $i < 5; $i++) {
            $this->masuk(['password' => 'salah']);
        }

        // Dari IP lain, email yang sama tidak ikut terblokir.
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->masuk()
            ->assertRedirect(route('menu'));
    }

    public function test_login_berhasil_menghapus_hitungan_gagal(): void
    {
        $this->pelanggan();

        for ($i = 0; $i < 4; $i++) {
            $this->masuk(['password' => 'salah']);
        }
        $this->masuk()->assertRedirect(route('menu'));
        Auth::logout();

        // Setelah berhasil, jatah 5 kali gagal berikutnya penuh lagi (percobaan ke-5 belum terblokir).
        for ($i = 0; $i < 4; $i++) {
            $this->masuk(['password' => 'salah']);
        }
        $this->masuk()->assertRedirect(route('menu'));

        $this->assertSame(0, RateLimiter::attempts(\Illuminate\Support\Str::transliterate('budi@contoh.com|127.0.0.1')));
    }

    public function test_pengguna_yang_sudah_login_tidak_bisa_membuka_halaman_masuk_atau_daftar(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/masuk')->assertRedirect(route('menu'));
        $this->get('/daftar')->assertRedirect(route('menu'));

        $this->actingAs(User::factory()->admin()->create())
            ->get('/masuk')->assertRedirect(route('admin.dashboard'));
    }
}
