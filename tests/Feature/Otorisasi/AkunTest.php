<?php

namespace Tests\Feature\Otorisasi;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@contoh.com',
            'no_hp' => '081234567801',
            'password' => 'sandi-lama-123',
        ]);
    }

    private function profil(array $ganti = []): array
    {
        return array_merge(['name' => 'Budi Santoso', 'no_hp' => '081234567801'], $ganti);
    }

    private function sandi(array $ganti = []): array
    {
        return array_merge([
            'current_password' => 'sandi-lama-123',
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ], $ganti);
    }

    public function test_halaman_akun_menampilkan_data_pengguna(): void
    {
        $this->actingAs($this->user)
            ->get('/akun')
            ->assertOk()
            ->assertSee('Akun saya')
            ->assertSee('value="Budi Santoso"', false)
            ->assertSee('value="081234567801"', false)
            ->assertSee('value="budi@contoh.com"', false)
            ->assertSee('Email tidak bisa diubah');
    }

    public function test_ubah_nama_dan_nomor_hp(): void
    {
        $this->actingAs($this->user)
            ->patch('/akun', $this->profil(['name' => 'Budi S. Wijaya', 'no_hp' => '+62 812-9999-0000']))
            ->assertRedirect(route('akun'))
            ->assertSessionHas('success', 'Profil diperbarui.');

        $this->user->refresh();
        $this->assertSame('Budi S. Wijaya', $this->user->name);
        $this->assertSame('081299990000', $this->user->no_hp);
    }

    public function test_toast_profil_diperbarui_tampil(): void
    {
        $this->actingAs($this->user)
            ->followingRedirects()
            ->patch('/akun', $this->profil(['name' => 'Budi Baru']))
            ->assertSee('Profil diperbarui.')
            ->assertSee('value="Budi Baru"', false);
    }

    public function test_nomor_hp_salah_format_ditolak(): void
    {
        $this->actingAs($this->user)
            ->from('/akun')
            ->patch('/akun', $this->profil(['no_hp' => '12345']))
            ->assertRedirect('/akun')
            ->assertSessionHasErrors(['no_hp' => 'Nomor HP harus diawali 08 atau +62 dan terdiri dari 10 sampai 15 digit.']);

        $this->assertSame('081234567801', $this->user->fresh()->no_hp);
    }

    public function test_nama_wajib_diisi(): void
    {
        $this->actingAs($this->user)->patch('/akun', $this->profil(['name' => '']))
            ->assertSessionHasErrors(['name' => 'Nama lengkap wajib diisi.']);
    }

    public function test_email_role_dan_status_tidak_bisa_diubah_lewat_form_profil(): void
    {
        $this->actingAs($this->user)->patch('/akun', $this->profil([
            'email' => 'penyusup@contoh.com',
            'role' => 'admin',
            'status_akun' => 'menunggu',
            'diverifikasi_oleh' => 999,
        ]));

        $user = $this->user->fresh();
        $this->assertSame('budi@contoh.com', $user->email);
        $this->assertSame(Role::Pelanggan, $user->role);
        $this->assertSame(StatusAkun::Diterima, $user->status_akun);
        $this->assertNull($user->diverifikasi_oleh);
    }

    public function test_ganti_kata_sandi_berhasil_dan_pengguna_tetap_login(): void
    {
        $tokenLama = $this->user->remember_token;

        $this->actingAs($this->user)
            ->put('/akun/kata-sandi', $this->sandi())
            ->assertRedirect(route('akun'))
            ->assertSessionHas('success', 'Kata sandi diganti.');

        $user = $this->user->fresh();
        $this->assertTrue(Hash::check('sandi-baru-456', $user->password));
        $this->assertFalse(Hash::check('sandi-lama-123', $user->password));
        $this->assertNotSame($tokenLama, $user->remember_token);
        $this->assertAuthenticatedAs($user);
    }

    public function test_kata_sandi_lama_salah_ditolak(): void
    {
        $this->actingAs($this->user)
            ->from('/akun')
            ->put('/akun/kata-sandi', $this->sandi(['current_password' => 'bukan-sandi-saya']))
            ->assertRedirect('/akun')
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah.']);

        // Kata sandi tidak berubah.
        $this->assertTrue(Hash::check('sandi-lama-123', $this->user->fresh()->password));
    }

    public function test_kata_sandi_lama_wajib_diisi(): void
    {
        $this->actingAs($this->user)
            ->put('/akun/kata-sandi', $this->sandi(['current_password' => '']))
            ->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini wajib diisi.']);

        $this->assertTrue(Hash::check('sandi-lama-123', $this->user->fresh()->password));
    }

    public function test_kata_sandi_baru_minimal_8_karakter(): void
    {
        $this->actingAs($this->user)
            ->put('/akun/kata-sandi', $this->sandi(['password' => 'pendek1', 'password_confirmation' => 'pendek1']))
            ->assertSessionHasErrors(['password' => 'Kata sandi baru minimal 8 karakter.']);
    }

    public function test_konfirmasi_kata_sandi_baru_harus_cocok(): void
    {
        $this->actingAs($this->user)
            ->put('/akun/kata-sandi', $this->sandi(['password_confirmation' => 'beda-sekali-789']))
            ->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi baru tidak cocok.']);
    }

    public function test_kata_sandi_baru_tidak_boleh_sama_dengan_yang_lama(): void
    {
        $this->actingAs($this->user)
            ->put('/akun/kata-sandi', $this->sandi(['password' => 'sandi-lama-123', 'password_confirmation' => 'sandi-lama-123']))
            ->assertSessionHasErrors(['password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.']);
    }

    public function test_tamu_tidak_bisa_mengubah_profil_atau_kata_sandi(): void
    {
        $this->patch('/akun', $this->profil())->assertRedirect(route('login'));
        $this->put('/akun/kata-sandi', $this->sandi())->assertRedirect(route('login'));
    }

    public function test_admin_tidak_bisa_memakai_rute_akun_pelanggan(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/akun', $this->profil())->assertForbidden();
        $this->actingAs($admin)->put('/akun/kata-sandi', $this->sandi())->assertForbidden();
    }

    public function test_kata_sandi_tidak_dikembalikan_ke_form_saat_validasi_gagal(): void
    {
        $this->actingAs($this->user)
            ->from('/akun')
            ->put('/akun/kata-sandi', $this->sandi(['current_password' => 'salah']))
            ->assertSessionMissing('_old_input.current_password')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_menu_akun_di_header_menautkan_ke_halaman_akun(): void
    {
        $this->actingAs($this->user)
            ->get('/menu')
            ->assertSee('href="'.route('akun').'"', false);
    }
}
