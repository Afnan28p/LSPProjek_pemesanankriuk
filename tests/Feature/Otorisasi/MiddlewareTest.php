<?php

namespace Tests\Feature\Otorisasi;

use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class MiddlewareTest extends TestCase
{
    use RefreshDatabase;

    // ---- role -----------------------------------------------------------------------------------

    public function test_pelanggan_membuka_admin_mendapat_403_dengan_pesan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Halaman ini hanya untuk admin.')
            ->assertSee('Ke daftar menu');
    }

    public function test_admin_membuka_akun_pelanggan_mendapat_403_dengan_pesan(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/akun')
            ->assertForbidden()
            ->assertSee('Halaman ini hanya untuk pelanggan.')
            ->assertSee('Ke dashboard admin');
    }

    public function test_role_yang_benar_diizinkan(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
        $this->actingAs(User::factory()->create())->get('/akun')->assertOk();
    }

    public function test_role_menerima_lebih_dari_satu_nilai(): void
    {
        Route::middleware(['auth', 'role:admin,pelanggan'])->get('/_uji-dua-role', fn () => 'ok');
        Route::middleware(['auth', 'role:admin,pelanggan'])->get('/_uji-dua-role-b', fn () => 'ok');

        $this->actingAs(User::factory()->admin()->create())->get('/_uji-dua-role')->assertOk();
        $this->actingAs(User::factory()->create())->get('/_uji-dua-role-b')->assertOk();
    }

    public function test_nama_role_yang_salah_ketik_dianggap_kesalahan_programmer(): void
    {
        Route::middleware(['auth', 'role:admn'])->get('/_uji-salah-ketik', fn () => 'ok');

        $this->withoutExceptionHandling();
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Role tidak dikenal pada middleware role: admn');

        $this->actingAs(User::factory()->admin()->create())->get('/_uji-salah-ketik');
    }

    // ---- tamu -----------------------------------------------------------------------------------

    public function test_tamu_membuka_akun_dialihkan_ke_masuk_dengan_pesan(): void
    {
        $this->get('/akun')->assertRedirect(route('login'));

        $this->followingRedirects()
            ->get('/akun')
            ->assertOk()
            ->assertSee('Masuk dulu untuk melanjutkan.');
    }

    public function test_tamu_membuka_admin_juga_dialihkan_ke_masuk(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_tamu_kembali_ke_halaman_tujuan_setelah_masuk(): void
    {
        User::factory()->create(['email' => 'budi@contoh.com']);

        $this->get('/akun')->assertRedirect(route('login'));

        $this->post('/masuk', ['email' => 'budi@contoh.com', 'password' => 'password'])
            ->assertRedirect(route('akun'));
    }

    public function test_permintaan_json_tanpa_login_mendapat_401_bukan_redirect(): void
    {
        $this->getJson('/akun')->assertUnauthorized();
    }

    // ---- akun.diterima --------------------------------------------------------------------------

    public static function statusBelumDiterima(): array
    {
        return [
            'menunggu' => [StatusAkun::Menunggu, 'Akunmu masih menunggu verifikasi admin, jadi belum bisa dipakai untuk masuk.'],
            'ditolak' => [StatusAkun::Ditolak, 'Pendaftaran akunmu ditolak, jadi akun ini tidak bisa dipakai untuk masuk.'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('statusBelumDiterima')]
    public function test_pelanggan_yang_login_tetapi_belum_diterima_dikeluarkan_paksa(StatusAkun $status, string $pesan): void
    {
        $user = User::factory()->create(['status_akun' => $status]);

        $this->actingAs($user)
            ->get('/akun')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['akun' => $pesan])
            ->assertSessionHas('status_akun', $status->value);

        $this->assertGuest();
    }

    public function test_status_yang_berubah_saat_sesi_aktif_menutup_sesi_pada_permintaan_berikutnya(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/akun')->assertOk();

        // Admin menolak akun ini ketika penggunanya masih login.
        $user->forceFill(['status_akun' => StatusAkun::Ditolak])->save();

        $this->get('/akun')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_pesan_akun_belum_diterima_tampil_di_halaman_masuk_dengan_tautan_status(): void
    {
        $user = User::factory()->menunggu()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->get('/akun')
            ->assertSee('masih menunggu verifikasi admin')
            ->assertSee('Cek status pendaftaran');
    }

    public function test_akun_belum_diterima_tetap_bisa_memakai_rute_keluar(): void
    {
        $this->actingAs(User::factory()->menunggu()->create())
            ->post('/keluar')
            ->assertRedirect(route('beranda'));

        $this->assertGuest();
    }

    public function test_admin_yang_belum_diterima_juga_dikeluarkan_dari_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['status_akun' => StatusAkun::Ditolak]);

        $this->actingAs($admin)->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ---- Gate admin -----------------------------------------------------------------------------

    public function test_gate_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $pelanggan = User::factory()->create();

        $this->assertTrue($admin->can('admin'));
        $this->assertFalse($pelanggan->can('admin'));
        $this->assertFalse(\Illuminate\Support\Facades\Gate::forUser(null)->allows('admin'));
    }

    public function test_pesan_enum_status_akun(): void
    {
        $this->assertNull(StatusAkun::Diterima->pesanTidakBisaMasuk());
        $this->assertStringContainsString('menunggu verifikasi', StatusAkun::Menunggu->pesanTidakBisaMasuk());
        $this->assertStringContainsString('ditolak', StatusAkun::Ditolak->pesanTidakBisaMasuk());
    }
}
