<?php

namespace Tests\Feature\Api;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_membuat_akun_menunggu_tanpa_token_dan_tidak_bisa_menjadi_admin(): void
    {
        $this->postJson('/api/auth/daftar', [
            'name' => 'Rina Pelanggan',
            'email' => 'Rina@Contoh.com',
            'no_hp' => '+6281234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
            'status_akun' => 'diterima',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'rina@contoh.com')
            ->assertJsonPath('data.status_akun.nilai', 'menunggu')
            ->assertJsonMissingPath('token');

        $user = User::where('email', 'rina@contoh.com')->firstOrFail();
        $this->assertSame(Role::Pelanggan, $user->role);
        $this->assertSame(StatusAkun::Menunggu, $user->status_akun);
        $this->assertSame('081234567890', $user->no_hp);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_daftar_dengan_data_salah_mengembalikan_422_berbahasa_indonesia(): void
    {
        User::factory()->create(['email' => 'ada@contoh.com']);

        $this->postJson('/api/auth/daftar', ['email' => 'ada@contoh.com', 'no_hp' => '123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'no_hp', 'password'])
            ->assertJsonPath('errors.no_hp.0', 'Nomor HP harus diawali 08 atau +62 dan terdiri dari 10 sampai 15 digit.');
    }

    public function test_cek_status_pendaftaran_butuh_email_dan_nomor_hp_yang_cocok(): void
    {
        User::factory()->ditolak()->create([
            'email' => 'andi@contoh.com', 'no_hp' => '081200000009', 'catatan_verifikasi' => 'Nomor tidak aktif.',
        ]);

        $this->postJson('/api/auth/status-pendaftaran', ['email' => 'andi@contoh.com', 'no_hp' => '081200000009'])
            ->assertOk()
            ->assertJsonPath('data.status_akun.nilai', 'ditolak')
            ->assertJsonPath('data.catatan', 'Nomor tidak aktif.');

        // Email benar tetapi nomor salah: pesan netral yang sama dengan email tidak terdaftar.
        $this->postJson('/api/auth/status-pendaftaran', ['email' => 'andi@contoh.com', 'no_hp' => '081299999999'])
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan. Periksa lagi email dan nomor HP yang kamu pakai saat mendaftar.');
    }

    public function test_masuk_memberi_token_bearer_yang_bisa_dipakai(): void
    {
        $user = User::factory()->create(['email' => 'budi@contoh.com']);

        $token = $this->postJson('/api/auth/masuk', ['email' => 'budi@contoh.com', 'password' => 'password', 'perangkat' => 'Postman'])
            ->assertOk()
            ->assertJsonPath('tipe_token', 'Bearer')
            ->assertJsonPath('user.email', 'budi@contoh.com')
            ->assertJsonMissingPath('user.password')
            ->json('token');

        $this->assertNotEmpty($token);
        $this->assertSame('Postman', $user->tokens()->first()->name);
        $this->assertNotNull($user->tokens()->first()->expires_at, 'Token harus punya masa berlaku.');

        $this->withToken($token)->getJson('/api/auth/saya')->assertOk()->assertJsonPath('data.email', 'budi@contoh.com');
    }

    public function test_akun_menunggu_dan_ditolak_tidak_mendapat_token(): void
    {
        $menunggu = User::factory()->menunggu()->create(['email' => 'sari@contoh.com']);
        $ditolak = User::factory()->ditolak()->create(['email' => 'andi@contoh.com']);

        $this->postJson('/api/auth/masuk', ['email' => 'sari@contoh.com', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('status_akun', 'menunggu');

        $this->postJson('/api/auth/masuk', ['email' => 'andi@contoh.com', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('status_akun', 'ditolak');

        $this->assertSame(0, $menunggu->tokens()->count() + $ditolak->tokens()->count());
    }

    public function test_kata_sandi_salah_422_dan_dibatasi_setelah_lima_kali(): void
    {
        User::factory()->create(['email' => 'budi@contoh.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/masuk', ['email' => 'budi@contoh.com', 'password' => 'salah'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('email');
        }

        // Percobaan ke-6, walau kata sandinya benar: masih diblokir.
        $this->postJson('/api/auth/masuk', ['email' => 'budi@contoh.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', fn (string $pesan) => str_contains($pesan, 'detik'));
    }

    public function test_tanpa_token_atau_token_palsu_401_json(): void
    {
        $this->getJson('/api/auth/saya')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->withToken('1|palsu')->getJson('/api/auth/saya')->assertUnauthorized();

        // Permintaan tanpa header Accept JSON tetap dijawab JSON (bukan dialihkan ke halaman /masuk).
        $this->get('/api/auth/saya')->assertUnauthorized()->assertHeader('content-type', 'application/json');
    }

    public function test_keluar_mencabut_token_yang_dipakai(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('uji')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/keluar')->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/saya')->assertUnauthorized();
    }

    public function test_token_kedaluwarsa_tidak_berlaku(): void
    {
        $token = User::factory()->create()->createToken('uji')->plainTextToken;

        $this->travel(8)->days();

        $this->withToken($token)->getJson('/api/auth/saya')->assertUnauthorized();
    }

    public function test_akun_yang_ditolak_setelah_masuk_kehilangan_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('uji')->plainTextToken;

        $user->forceFill(['status_akun' => StatusAkun::Ditolak])->save();

        $this->withToken($token)->getJson('/api/auth/saya')
            ->assertForbidden()
            ->assertJsonPath('message', StatusAkun::Ditolak->pesanTidakBisaMasuk());

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_pelanggan_tidak_bisa_membuka_endpoint_admin_dan_sebaliknya(): void
    {
        $pelanggan = User::factory()->create()->createToken('uji')->plainTextToken;
        $admin = User::factory()->admin()->create()->createToken('uji')->plainTextToken;

        $this->withToken($pelanggan)->getJson('/api/admin/ringkasan')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($admin)->getJson('/api/pesanan')->assertForbidden();
    }

    public function test_ubah_profil_dan_ganti_kata_sandi_mencabut_token_lain(): void
    {
        $user = User::factory()->create(['email' => 'budi@contoh.com']);
        $tokenIni = $user->createToken('ponsel')->plainTextToken;
        $user->createToken('laptop');

        $this->withToken($tokenIni)->patchJson('/api/akun', ['name' => 'Budi Baru', 'no_hp' => '081311112222', 'role' => 'admin'])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Budi Baru')
            ->assertJsonPath('data.role.nilai', 'pelanggan');

        $this->withToken($tokenIni)->putJson('/api/akun/kata-sandi', ['current_password' => 'salah', 'password' => 'barubaru1', 'password_confirmation' => 'barubaru1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->withToken($tokenIni)->putJson('/api/akun/kata-sandi', ['current_password' => 'password', 'password' => 'barubaru1', 'password_confirmation' => 'barubaru1'])
            ->assertOk();

        $this->assertSame(['ponsel'], $user->tokens()->pluck('name')->all());
    }
}
