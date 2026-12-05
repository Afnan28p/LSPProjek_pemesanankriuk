<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\IsiAwalProduksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersiapanProduksiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_di_produksi_hanya_mengisi_katalog_tanpa_akun_contoh(): void
    {
        Storage::fake('public');
        $this->app['env'] = 'production';

        // Di produksi, db:seed meminta --force; itu sendiri pengaman agar tidak tak sengaja menjalankannya.
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertGreaterThan(0, Kategori::count());
        $this->assertGreaterThan(0, Menu::count());
        $this->assertSame(0, User::count());
        $this->assertSame(0, Pesanan::count());
    }

    public function test_buat_admin_membuat_akun_admin_yang_bisa_login(): void
    {
        $this->artisan('kriyuk:buat-admin', ['email' => 'pemilik@contoh.test', '--nama' => 'Pemilik'])
            ->expectsQuestion('Kata sandi (minimal 10 karakter)', 'sandi-kuat-123')
            ->expectsQuestion('Ulangi kata sandi', 'sandi-kuat-123')
            ->assertSuccessful();

        $admin = User::where('email', 'pemilik@contoh.test')->firstOrFail();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(StatusAkun::Diterima, $admin->status_akun);
        $this->assertTrue(Hash::check('sandi-kuat-123', $admin->password));

        $this->post('/masuk', ['email' => 'pemilik@contoh.test', 'password' => 'sandi-kuat-123'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_buat_admin_menolak_sandi_pendek_beda_dan_email_ganda(): void
    {
        $this->artisan('kriyuk:buat-admin', ['email' => 'a@contoh.test'])
            ->expectsQuestion('Kata sandi (minimal 10 karakter)', 'pendek')
            ->assertFailed();

        $this->artisan('kriyuk:buat-admin', ['email' => 'a@contoh.test'])
            ->expectsQuestion('Kata sandi (minimal 10 karakter)', 'sandi-kuat-123')
            ->expectsQuestion('Ulangi kata sandi', 'sandi-lain-456')
            ->assertFailed();

        User::factory()->create(['email' => 'ada@contoh.test']);
        $this->artisan('kriyuk:buat-admin', ['email' => 'ada@contoh.test'])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'a@contoh.test']);
    }

    public function test_migrate_di_produksi_tetap_bertanya_bila_flag_mati(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('migrate')
            ->expectsConfirmation('Are you sure you want to run this command?', 'no')
            ->assertFailed();
    }

    public function test_migrate_di_produksi_tanpa_pertanyaan_bila_flag_menyala(): void
    {
        $this->app['env'] = 'production';
        config(['produksi.otomatis' => true]);

        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_isi_awal_mengisi_katalog_dan_admin_sekali_saja(): void
    {
        Storage::fake('public');
        config([
            'produksi.admin_email' => 'pemilik@contoh.test',
            'produksi.admin_password' => 'sandi-kuat-123',
        ]);

        app(IsiAwalProduksi::class)->jalankan();
        app(IsiAwalProduksi::class)->jalankan();

        $this->assertGreaterThan(0, Kategori::count());
        $this->assertGreaterThan(0, Menu::count());
        $this->assertSame(1, User::where('role', Role::Admin)->count());
        $this->assertTrue(Hash::check('sandi-kuat-123', User::firstWhere('email', 'pemilik@contoh.test')->password));
    }

    public function test_isi_awal_tidak_membuat_admin_bila_sandi_pendek_atau_sudah_ada_admin(): void
    {
        Storage::fake('public');
        config(['produksi.admin_email' => 'a@contoh.test', 'produksi.admin_password' => 'pendek']);
        app(IsiAwalProduksi::class)->jalankan();
        $this->assertSame(0, User::count());

        User::factory()->admin()->create();
        config(['produksi.admin_password' => 'sandi-kuat-123']);
        app(IsiAwalProduksi::class)->jalankan();
        $this->assertSame(1, User::count());
    }
}
