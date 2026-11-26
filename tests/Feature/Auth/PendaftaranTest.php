<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $ganti = []): array
    {
        return array_merge([
            'name' => 'Rina Marlina',
            'email' => 'rina@contoh.com',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $ganti);
    }

    public function test_halaman_daftar_tampil(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar akun Kriyuk')
            ->assertSee('memverifikasi akunmu biasanya dalam hitungan jam')
            ->assertSee('Tampilkan kata sandi', false);
    }

    public function test_daftar_sukses_menyimpan_akun_menunggu_dan_tidak_login(): void
    {
        $this->post('/daftar', $this->data())
            ->assertRedirect(route('status-pendaftaran'))
            ->assertSessionHas('success')
            ->assertSessionHasInput('email', 'rina@contoh.com');

        $this->assertGuest();

        $user = User::where('email', 'rina@contoh.com')->firstOrFail();
        $this->assertSame('Rina Marlina', $user->name);
        $this->assertSame(Role::Pelanggan, $user->role);
        $this->assertSame(StatusAkun::Menunggu, $user->status_akun);
        $this->assertFalse($user->akunDiterima());
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
    }

    public function test_setelah_daftar_halaman_status_menampilkan_toast_dan_email_terisi(): void
    {
        $this->followingRedirects()
            ->post('/daftar', $this->data())
            ->assertOk()
            ->assertSee('menunggu verifikasi admin')
            ->assertSee('value="rina@contoh.com"', false);
    }

    public function test_pendaftar_tidak_bisa_menjadikan_dirinya_admin_atau_langsung_diterima(): void
    {
        $this->post('/daftar', $this->data(['role' => 'admin', 'status_akun' => 'diterima']));

        $user = User::where('email', 'rina@contoh.com')->firstOrFail();
        $this->assertSame(Role::Pelanggan, $user->role);
        $this->assertSame(StatusAkun::Menunggu, $user->status_akun);
    }

    public function test_email_dan_nomor_hp_dirapikan_sebelum_disimpan(): void
    {
        $this->post('/daftar', $this->data(['email' => '  Rina@Contoh.COM ', 'no_hp' => '+62 812-3456-7890']));

        $user = User::firstOrFail();
        $this->assertSame('rina@contoh.com', $user->email);
        $this->assertSame('081234567890', $user->no_hp);
    }

    public function test_email_duplikat_ditolak_dengan_pesan_indonesia(): void
    {
        User::factory()->create(['email' => 'rina@contoh.com']);

        $this->from('/daftar')
            ->post('/daftar', $this->data(['email' => 'RINA@contoh.com']))
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Cek status pendaftaranmu, atau masuk bila akunmu sudah diterima.']);

        $this->assertSame(1, User::count());
    }

    public static function nomorHpTidakValid(): array
    {
        return [
            'terlalu pendek' => ['08123'],
            'bukan awalan 08' => ['07123456789'],
            'awalan 62 tanpa plus' => ['6281234567890'],
            'mengandung huruf' => ['0812345abc90'],
            'lebih dari 15 digit' => ['0812345678901234'],
            'hanya +62' => ['+62'],
            'kosong' => [''],
        ];
    }

    #[DataProvider('nomorHpTidakValid')]
    public function test_nomor_hp_dengan_format_salah_ditolak(string $nomor): void
    {
        $this->post('/daftar', $this->data(['no_hp' => $nomor]))
            ->assertSessionHasErrors('no_hp');

        $this->assertSame(0, User::count());
    }

    public static function nomorHpValid(): array
    {
        return [
            '10 digit (batas bawah)' => ['0812345678', '0812345678'],
            '15 digit (batas atas)' => ['081234567890123', '081234567890123'],
            'dengan +62' => ['+6281234567890', '081234567890'],
            'dengan spasi dan strip' => ['0812 3456-7890', '081234567890'],
        ];
    }

    #[DataProvider('nomorHpValid')]
    public function test_nomor_hp_format_indonesia_diterima_dan_disimpan_dalam_bentuk_lokal(string $masuk, string $tersimpan): void
    {
        $this->post('/daftar', $this->data(['no_hp' => $masuk]))->assertSessionHasNoErrors();

        $this->assertSame($tersimpan, User::firstOrFail()->no_hp);
    }

    public function test_pesan_error_nomor_hp_berbahasa_indonesia(): void
    {
        $this->from('/daftar')
            ->post('/daftar', $this->data(['no_hp' => '123']))
            ->assertSessionHasErrors(['no_hp' => 'Nomor HP harus diawali 08 atau +62 dan terdiri dari 10 sampai 15 digit.']);
    }

    public function test_kata_sandi_minimal_8_karakter(): void
    {
        $this->post('/daftar', $this->data(['password' => 'pendek1', 'password_confirmation' => 'pendek1']))
            ->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);

        $this->assertSame(0, User::count());
    }

    public function test_konfirmasi_kata_sandi_harus_cocok(): void
    {
        $this->post('/daftar', $this->data(['password_confirmation' => 'beda12345']))
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi tidak cocok.']);
    }

    public function test_nama_wajib_diisi_dan_minimal_3_karakter(): void
    {
        $this->post('/daftar', $this->data(['name' => '']))->assertSessionHasErrors('name');
        $this->post('/daftar', $this->data(['name' => 'Al']))->assertSessionHasErrors('name');
    }

    public function test_email_harus_valid(): void
    {
        $this->post('/daftar', $this->data(['email' => 'bukan-email']))
            ->assertSessionHasErrors('email');
    }

    public function test_kata_sandi_tidak_dikembalikan_ke_form_saat_validasi_gagal(): void
    {
        $this->from('/daftar')->post('/daftar', $this->data(['no_hp' => '123']))
            ->assertSessionDoesntHaveErrors(['password'])
            ->assertSessionMissing('_old_input.password');
    }
}
