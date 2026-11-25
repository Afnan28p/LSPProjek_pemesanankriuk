<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatusPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_halaman_cek_status_tampil(): void
    {
        $this->get('/status-pendaftaran')
            ->assertOk()
            ->assertSee('Cek status pendaftaran')
            ->assertDontSee('Tanggal daftar');
    }

    public function test_data_cocok_menampilkan_kartu_status_menunggu(): void
    {
        Carbon::setTestNow('2026-11-20 09:30:00');
        User::factory()->menunggu()->create(['name' => 'Sari Wulandari', 'email' => 'sari@contoh.com', 'no_hp' => '081234567802']);

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'sari@contoh.com', 'no_hp' => '081234567802'])
            ->assertOk()
            ->assertSee('Sari Wulandari')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Tanggal daftar')
            ->assertSee('Jumat, 20 November 2026, 09.30 WIB')
            ->assertDontSee('Tanggal verifikasi')
            ->assertDontSee('Masuk sekarang');
    }

    public function test_akun_diterima_menampilkan_tanggal_verifikasi_dan_tombol_masuk(): void
    {
        User::factory()->create([
            'email' => 'budi@contoh.com',
            'no_hp' => '081234567801',
            'diverifikasi_pada' => '2026-11-21 14:05:00',
        ]);

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'budi@contoh.com', 'no_hp' => '081234567801'])
            ->assertSee('Diterima')
            ->assertSee('Tanggal verifikasi')
            ->assertSee('Sabtu, 21 November 2026, 14.05 WIB')
            ->assertSee('Masuk sekarang');
    }

    public function test_akun_ditolak_menampilkan_catatan_admin_tanpa_tombol_masuk(): void
    {
        User::factory()->ditolak()->create([
            'email' => 'andi@contoh.com',
            'no_hp' => '081234567803',
            'catatan_verifikasi' => 'Nomor HP tidak dapat dihubungi.',
            'diverifikasi_pada' => now(),
        ]);

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'andi@contoh.com', 'no_hp' => '081234567803'])
            ->assertSee('Ditolak')
            ->assertSee('Catatan admin')
            ->assertSee('Nomor HP tidak dapat dihubungi.')
            ->assertDontSee('Masuk sekarang');
    }

    public function test_nomor_hp_yang_salah_menampilkan_pesan_netral_tanpa_membocorkan_data(): void
    {
        User::factory()->create(['name' => 'Budi Rahasia', 'email' => 'budi@contoh.com', 'no_hp' => '081234567801']);

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'budi@contoh.com', 'no_hp' => '089999999999'])
            ->assertOk()
            ->assertSee('Data tidak ditemukan')
            ->assertDontSee('Budi Rahasia')
            ->assertDontSee('Tanggal daftar');
    }

    public function test_email_yang_tidak_terdaftar_menampilkan_pesan_yang_sama_persis(): void
    {
        User::factory()->create(['email' => 'budi@contoh.com', 'no_hp' => '081234567801']);

        $pesan = 'Data tidak ditemukan. Periksa lagi email dan nomor HP yang kamu pakai saat mendaftar.';

        // Kedua kasus menghasilkan pesan yang sama persis: pengunjung tidak bisa membedakan
        // "email tidak terdaftar" dari "nomor HP salah".
        $this->post('/status-pendaftaran', ['email' => 'budi@contoh.com', 'no_hp' => '089999999999'])
            ->assertSessionHasErrors(['data' => $pesan]);

        $this->post('/status-pendaftaran', ['email' => 'tidak-ada@contoh.com', 'no_hp' => '081234567801'])
            ->assertSessionHasErrors(['data' => $pesan]);
    }

    public function test_nomor_hp_boleh_ditulis_dengan_plus_62_atau_spasi(): void
    {
        User::factory()->create(['email' => 'budi@contoh.com', 'no_hp' => '081234567890']);

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => ' Budi@Contoh.com ', 'no_hp' => '+62 812-3456-7890'])
            ->assertSee('Tanggal daftar');
    }

    public function test_akun_admin_tidak_bisa_dicari_lewat_halaman_ini(): void
    {
        User::factory()->admin()->create(['email' => 'admin@contoh.com', 'no_hp' => '081200000001']);

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'admin@contoh.com', 'no_hp' => '081200000001'])
            ->assertSee('Data tidak ditemukan');
    }

    public function test_email_dan_nomor_hp_wajib_diisi(): void
    {
        $this->post('/status-pendaftaran', [])->assertSessionHasErrors(['email', 'no_hp']);
    }

    public function test_dibatasi_10_percobaan_per_menit_dengan_halaman_429_berbahasa_indonesia(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->post('/status-pendaftaran', ['email' => 'x@contoh.com', 'no_hp' => '081234567890'])
                ->assertRedirect(route('status-pendaftaran'));
        }

        $this->post('/status-pendaftaran', ['email' => 'x@contoh.com', 'no_hp' => '081234567890'])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan')
            ->assertSee('detik');
    }

    public function test_batas_percobaan_tidak_berlaku_untuk_membuka_halaman(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->get('/status-pendaftaran')->assertOk();
        }
    }
}
