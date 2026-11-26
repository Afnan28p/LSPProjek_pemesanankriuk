<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VerifikasiAkunTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin Kriyuk']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function menunggu(string $nama = 'Sari Wulandari', array $atribut = []): User
    {
        return User::factory()->menunggu()->create($atribut + ['name' => $nama, 'email' => str($nama)->slug().'@contoh.com']);
    }

    // ---- akses --------------------------------------------------------------------------------

    public function test_pelanggan_tidak_bisa_mengakses_daftar_maupun_aksi(): void
    {
        $pelanggan = User::factory()->create();
        $target = $this->menunggu();

        $this->actingAs($pelanggan)->get('/admin/akun')->assertForbidden();
        $this->actingAs($pelanggan)->post("/admin/akun/{$target->id}/terima")->assertForbidden();
        $this->actingAs($pelanggan)->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'tidak boleh'])->assertForbidden();

        $this->assertSame(StatusAkun::Menunggu, $target->fresh()->status_akun);
    }

    public function test_tamu_dialihkan_ke_masuk(): void
    {
        $target = $this->menunggu();

        $this->get('/admin/akun')->assertRedirect(route('login'));
        $this->post("/admin/akun/{$target->id}/terima")->assertRedirect(route('login'));
    }

    // ---- daftar, tab, cari, halaman -----------------------------------------------------------

    public function test_tab_bawaan_menunggu_dengan_jumlah_di_setiap_tab(): void
    {
        $this->menunggu('Sari Wulandari');
        $this->menunggu('Dewi Lestari');
        User::factory()->create(['name' => 'Budi Santoso']);
        User::factory()->ditolak()->create(['name' => 'Andi Pratama']);

        $respons = $this->actingAs($this->admin)->get('/admin/akun')->assertOk();

        $respons->assertSee('Verifikasi akun')
            ->assertSee('Sari Wulandari')->assertSee('Dewi Lestari')
            ->assertDontSee('Budi Santoso')->assertDontSee('Andi Pratama')
            ->assertSeeInOrder(['Menunggu', '2', 'Diterima', '1', 'Ditolak', '1', 'Semua', '4']);
    }

    public function test_tab_diterima_ditolak_dan_semua(): void
    {
        $this->menunggu('Sari Wulandari');
        User::factory()->create(['name' => 'Budi Santoso']);
        User::factory()->ditolak()->create(['name' => 'Andi Pratama']);

        $this->actingAs($this->admin)->get('/admin/akun?status=diterima')
            ->assertSee('Budi Santoso')->assertDontSee('Sari Wulandari')->assertDontSee('Andi Pratama');

        $this->get('/admin/akun?status=ditolak')
            ->assertSee('Andi Pratama')->assertDontSee('Budi Santoso');

        $this->get('/admin/akun?status=semua')
            ->assertSee('Sari Wulandari')->assertSee('Budi Santoso')->assertSee('Andi Pratama');
    }

    public function test_antrean_menunggu_diurutkan_dari_yang_paling_lama_mendaftar(): void
    {
        User::factory()->menunggu()->create(['name' => 'Terbaru', 'created_at' => '2026-11-25 10:00:00']);
        User::factory()->menunggu()->create(['name' => 'Terlama', 'created_at' => '2026-11-20 10:00:00']);
        User::factory()->menunggu()->create(['name' => 'Tengah', 'created_at' => '2026-11-23 10:00:00']);

        $this->actingAs($this->admin)->get('/admin/akun')
            ->assertSeeInOrder(['Terlama', 'Tengah', 'Terbaru']);
    }

    public function test_tab_lain_diurutkan_dari_yang_terbaru(): void
    {
        User::factory()->create(['name' => 'Lama', 'created_at' => '2026-11-20 10:00:00']);
        User::factory()->create(['name' => 'Baru', 'created_at' => '2026-11-25 10:00:00']);

        $this->actingAs($this->admin)->get('/admin/akun?status=diterima')
            ->assertSeeInOrder(['Baru', 'Lama']);
    }

    public function test_status_tidak_dikenal_dianggap_menunggu(): void
    {
        $this->menunggu('Sari Wulandari');
        User::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($this->admin)->get('/admin/akun?status=sembarang')
            ->assertSee('Sari Wulandari')->assertDontSee('Budi Santoso');
    }

    public function test_akun_admin_tidak_ikut_daftar_dan_hitungan(): void
    {
        User::factory()->admin()->create(['name' => 'Admin Kedua']);

        $this->actingAs($this->admin)->get('/admin/akun?status=semua')
            ->assertDontSee('Admin Kedua')
            ->assertSee('Belum ada pendaftar');
    }

    public function test_cari_berdasarkan_nama_atau_email(): void
    {
        $this->menunggu('Sari Wulandari');
        $this->menunggu('Dewi Lestari', ['email' => 'dewi.rahasia@contoh.com']);

        $this->actingAs($this->admin)->get('/admin/akun?q=wulan')
            ->assertSee('Sari Wulandari')->assertDontSee('Dewi Lestari');

        $this->get('/admin/akun?q=rahasia')
            ->assertSee('Dewi Lestari')->assertDontSee('Sari Wulandari');
    }

    public function test_karakter_pencarian_sql_dianggap_huruf_biasa(): void
    {
        $this->menunggu('Sari Wulandari');

        // "%" tidak boleh menjadi wildcard yang cocok dengan semua nama.
        $this->actingAs($this->admin)->get('/admin/akun?q=%25')
            ->assertDontSee('Sari Wulandari')
            ->assertSee('Tidak ada akun yang cocok');
    }

    public function test_hasil_pencarian_kosong_menampilkan_pesan(): void
    {
        $this->menunggu('Sari Wulandari');

        $this->actingAs($this->admin)->get('/admin/akun?q=tidakada')
            ->assertSee('Tidak ada akun yang cocok');
    }

    public function test_antrean_menunggu_kosong_menampilkan_empty_state(): void
    {
        $this->actingAs($this->admin)->get('/admin/akun')
            ->assertSee('Tidak ada akun yang menunggu verifikasi');
    }

    public function test_pagination_10_per_halaman_dan_filter_ikut_terbawa(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->menunggu(sprintf('Pendaftar %02d', $i));
        }

        $this->actingAs($this->admin)->get('/admin/akun')
            ->assertSee('Pendaftar 01')->assertSee('Pendaftar 10')->assertDontSee('Pendaftar 11');

        $this->get('/admin/akun?page=2')
            ->assertSee('Pendaftar 11')->assertSee('Pendaftar 12')->assertDontSee('Pendaftar 01')
            ->assertSee('Menampilkan')->assertSee('dari')->assertSee('hasil')
            ->assertDontSee('Showing')
            ->assertSee('aria-current="page"', false)
            ->assertSee('Sebelumnya')->assertSee('Berikutnya')
            ->assertDontSee('&amp;laquo;', false)->assertDontSee('&amp;raquo;', false);

        // Tautan halaman membawa tab dan pencarian yang sedang aktif.
        $this->get('/admin/akun?status=menunggu&q=Pendaftar')
            ->assertSee('q=Pendaftar', false);
    }

    public function test_tanggal_daftar_relatif_dengan_tanggal_lengkap_di_title(): void
    {
        Carbon::setTestNow('2026-11-25 12:00:00');
        User::factory()->menunggu()->create(['name' => 'Sari Wulandari', 'created_at' => '2026-11-25 09:00:00']);

        $this->actingAs($this->admin)->get('/admin/akun')
            ->assertSee('3 jam yang lalu')
            ->assertSee('title="Rabu, 25 November 2026, 09.00 WIB"', false);
    }

    public function test_tab_non_menunggu_menampilkan_siapa_yang_memverifikasi_dan_alasan(): void
    {
        User::factory()->ditolak()->create([
            'name' => 'Andi Pratama',
            'catatan_verifikasi' => 'Nomor HP tidak dapat dihubungi.',
            'diverifikasi_oleh' => $this->admin->id,
            'diverifikasi_pada' => now(),
        ]);

        $this->actingAs($this->admin)->get('/admin/akun?status=ditolak')
            ->assertSee('Oleh Admin Kriyuk')
            ->assertSee('Alasan: Nomor HP tidak dapat dihubungi.');
    }

    // ---- terima -------------------------------------------------------------------------------

    public function test_terima_mengubah_status_dan_mencatat_verifikator(): void
    {
        Carbon::setTestNow('2026-11-25 10:00:00');
        $target = $this->menunggu();

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/terima")
            ->assertRedirect(route('admin.akun.index'))
            ->assertSessionHas('success', 'Akun Sari Wulandari diterima. Pelanggan sudah bisa masuk.');

        $target->refresh();
        $this->assertSame(StatusAkun::Diterima, $target->status_akun);
        $this->assertSame($this->admin->id, $target->diverifikasi_oleh);
        $this->assertEquals(now(), $target->diverifikasi_pada);
        $this->assertNull($target->catatan_verifikasi);
        $this->assertTrue($target->akunDiterima());
    }

    public function test_setelah_diterima_pelanggan_bisa_login(): void
    {
        $target = $this->menunggu('Sari Wulandari', ['email' => 'sari@contoh.com']);

        $this->post('/masuk', ['email' => 'sari@contoh.com', 'password' => 'password'])->assertSessionHasErrors('akun');
        $this->assertGuest();

        $this->actingAs($this->admin)->post("/admin/akun/{$target->id}/terima");
        auth()->logout();

        $this->post('/masuk', ['email' => 'sari@contoh.com', 'password' => 'password'])->assertRedirect(route('menu'));
        $this->assertAuthenticatedAs($target);
    }

    public function test_aksi_kembali_ke_daftar_dengan_filter_yang_sama(): void
    {
        $target = $this->menunggu('Sari Wulandari');

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/terima", ['status' => 'menunggu', 'q' => 'sari', 'page' => '1'])
            ->assertRedirect(route('admin.akun.index', ['status' => 'menunggu', 'q' => 'sari', 'page' => '1']));
    }

    public function test_toast_hasil_aksi_tampil_di_daftar(): void
    {
        $target = $this->menunggu();

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->post("/admin/akun/{$target->id}/terima")
            ->assertSee('Akun Sari Wulandari diterima.');
    }

    public function test_halaman_terakhir_yang_kosong_pindah_ke_halaman_terakhir_yang_ada(): void
    {
        $this->menunggu('Hanya Satu');

        $this->actingAs($this->admin)
            ->get('/admin/akun?page=5')
            ->assertRedirect(route('admin.akun.index', ['status' => 'menunggu', 'page' => 1]));
    }

    // ---- tolak --------------------------------------------------------------------------------

    public function test_tolak_dengan_alasan_menyimpan_status_alasan_dan_verifikator(): void
    {
        $target = $this->menunggu();

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'Nomor HP tidak dapat dihubungi.'])
            ->assertRedirect(route('admin.akun.index'))
            ->assertSessionHas('success', 'Akun Sari Wulandari ditolak.');

        $target->refresh();
        $this->assertSame(StatusAkun::Ditolak, $target->status_akun);
        $this->assertSame('Nomor HP tidak dapat dihubungi.', $target->catatan_verifikasi);
        $this->assertSame($this->admin->id, $target->diverifikasi_oleh);
        $this->assertNotNull($target->diverifikasi_pada);
    }

    public function test_tolak_tanpa_alasan_gagal_dan_status_tidak_berubah(): void
    {
        $target = $this->menunggu();

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/tolak", ['alasan' => '', 'status' => 'menunggu', 'q' => 'sari'])
            ->assertRedirect(route('admin.akun.index', ['status' => 'menunggu', 'q' => 'sari']))
            ->assertSessionHasErrors(['alasan' => 'Alasan penolakan wajib diisi.'])
            ->assertSessionHas('tolak_gagal', $target->id);

        $this->assertSame(StatusAkun::Menunggu, $target->fresh()->status_akun);
        $this->assertNull($target->fresh()->diverifikasi_oleh);
    }

    public function test_alasan_terlalu_pendek_ditolak(): void
    {
        $target = $this->menunggu();

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'no'])
            ->assertSessionHasErrors(['alasan' => 'Alasan penolakan minimal 5 karakter.']);
    }

    public function test_setelah_tolak_gagal_modal_dibuka_ulang_dengan_error_dan_isian_dipertahankan(): void
    {
        $target = $this->menunggu('Sari Wulandari');

        $this->actingAs($this->admin)
            ->followingRedirects()
            ->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'no'])
            ->assertSee('Alasan penolakan minimal 5 karakter.')
            ->assertSee("modal-buka', 'tolak-akun'", false)
            // Akun yang gagal ditolak menjadi state awal Alpine (JSON di dalam string JS), sehingga modal
            // tolak terbuka untuk akun yang sama.
            ->assertSee("akun: JSON.parse('{\\u0022nama\\u0022:\\u0022Sari Wulandari", false)
            ->assertSee('>no</textarea>', false);
    }

    // ---- keamanan konkuren dan batas -----------------------------------------------------------

    public function test_verifikasi_ganda_ditolak_dengan_pesan_admin_lain(): void
    {
        $target = $this->menunggu();
        $adminLain = User::factory()->admin()->create(['name' => 'Admin Lain']);

        $this->actingAs($adminLain)->post("/admin/akun/{$target->id}/terima");

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'Terlambat ditolak.'])
            ->assertSessionHas('error', 'Akun ini sudah diverifikasi oleh admin lain.');

        $target->refresh();
        $this->assertSame(StatusAkun::Diterima, $target->status_akun);
        $this->assertSame($adminLain->id, $target->diverifikasi_oleh);
        $this->assertNull($target->catatan_verifikasi);
    }

    public function test_menerima_dua_kali_juga_ditolak(): void
    {
        $target = $this->menunggu();

        $this->actingAs($this->admin)->post("/admin/akun/{$target->id}/terima");
        $this->post("/admin/akun/{$target->id}/terima")
            ->assertSessionHas('error', 'Akun ini sudah diverifikasi oleh admin lain.');
    }

    public function test_status_dibaca_ulang_dari_database_di_dalam_transaksi_bukan_dari_model_usang(): void
    {
        $target = $this->menunggu('Sari Wulandari');
        $adminLain = User::factory()->admin()->create(['name' => 'Admin Lain']);
        $sudah = false;

        // Mensimulasikan balapan: tepat setelah route binding memuat akun (status masih "menunggu"),
        // admin lain menerimanya lebih dulu. Model $user di controller sekarang usang.
        User::retrieved(function (User $u) use (&$sudah, $target, $adminLain) {
            if ($sudah || $u->getKey() !== $target->getKey()) {
                return;
            }
            $sudah = true;

            DB::table('users')->where('id', $target->id)->update([
                'status_akun' => 'diterima',
                'diverifikasi_oleh' => $adminLain->id,
            ]);
        });

        $this->actingAs($this->admin)
            ->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'Alasan penolakan lengkap.'])
            ->assertSessionHas('error', 'Akun ini sudah diverifikasi oleh admin lain.');

        $fresh = $target->fresh();
        $this->assertSame(StatusAkun::Diterima, $fresh->status_akun);
        $this->assertSame($adminLain->id, $fresh->diverifikasi_oleh);
        $this->assertNull($fresh->catatan_verifikasi);
    }

    public function test_admin_tidak_bisa_memverifikasi_akun_admin(): void
    {
        $adminLain = User::factory()->admin()->create(['status_akun' => StatusAkun::Menunggu]);

        $this->actingAs($this->admin)->post("/admin/akun/{$adminLain->id}/terima")->assertForbidden();
        $this->actingAs($this->admin)->post("/admin/akun/{$adminLain->id}/tolak", ['alasan' => 'Tidak boleh ditolak.'])->assertForbidden();

        $this->assertSame(StatusAkun::Menunggu, $adminLain->fresh()->status_akun);
        $this->assertSame(Role::Admin, $adminLain->fresh()->role);
    }

    public function test_input_tambahan_tidak_bisa_mengubah_role_atau_verifikator(): void
    {
        $target = $this->menunggu();

        $this->actingAs($this->admin)->post("/admin/akun/{$target->id}/terima", [
            'role' => 'admin',
            'diverifikasi_oleh' => 999,
            'status_akun' => 'ditolak',
        ]);

        $target->refresh();
        $this->assertSame(Role::Pelanggan, $target->role);
        $this->assertSame(StatusAkun::Diterima, $target->status_akun);
        $this->assertSame($this->admin->id, $target->diverifikasi_oleh);
    }

    // ---- badge sidebar ------------------------------------------------------------------------

    public function test_badge_jumlah_akun_menunggu_tampil_di_sidebar_semua_halaman_admin(): void
    {
        $this->menunggu('Sari Wulandari');
        $this->menunggu('Dewi Lestari');
        $this->menunggu('Rina Marlina');

        // Dashboard adalah halaman lain di luar daftar akun.
        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('$store.menunggu.akun">3</span><span class="sr-only"> menunggu</span>', false);

        $this->get('/admin/akun')->assertSee('$store.menunggu.akun">3</span><span class="sr-only"> menunggu</span>', false);
    }

    public function test_badge_hilang_bila_tidak_ada_akun_menunggu_dan_berkurang_setelah_aksi(): void
    {
        $target = $this->menunggu();

        // Badge selalu ada di HTML (angkanya diperbarui polling); tanpa akun menunggu ia disembunyikan (x-cloak) dan angkanya 0.
        $this->actingAs($this->admin)->get('/admin')->assertSee('$store.menunggu.akun">1</span>', false);

        $this->post("/admin/akun/{$target->id}/terima");

        $this->get('/admin')->assertSee('$store.menunggu.akun">0</span>', false)->assertDontSee('$store.menunggu.akun">1</span>', false);
    }

    // ---- alur lengkap -------------------------------------------------------------------------

    public function test_alur_lengkap_daftar_cek_status_terima_cek_status_dan_login(): void
    {
        // 1. Pelanggan mendaftar: tidak login, akun menunggu.
        $this->post('/daftar', [
            'name' => 'Rina Marlina', 'email' => 'rina@contoh.com', 'no_hp' => '+62 812-3456-7890',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('status-pendaftaran'));
        $this->assertGuest();

        // 2. Cek status: menunggu.
        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'rina@contoh.com', 'no_hp' => '081234567890'])
            ->assertSee('Menunggu verifikasi')->assertDontSee('Masuk sekarang');

        // 3. Login ditolak karena belum diterima.
        $this->post('/masuk', ['email' => 'rina@contoh.com', 'password' => 'rahasia123'])->assertSessionHasErrors('akun');

        // 4. Admin melihat di antrean dan menerima.
        $rina = User::where('email', 'rina@contoh.com')->firstOrFail();
        $this->actingAs($this->admin)->get('/admin/akun')->assertSee('Rina Marlina');
        $this->post("/admin/akun/{$rina->id}/terima")->assertSessionHas('success');
        auth()->logout();

        // 5. Cek status: diterima, ada tombol masuk.
        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'rina@contoh.com', 'no_hp' => '081234567890'])
            ->assertSee('Diterima')->assertSee('Tanggal verifikasi')->assertSee('Masuk sekarang');

        // 6. Login berhasil.
        $this->post('/masuk', ['email' => 'rina@contoh.com', 'password' => 'rahasia123'])->assertRedirect(route('menu'));
        $this->assertAuthenticatedAs($rina);
    }

    public function test_alasan_penolakan_terlihat_oleh_pendaftar_di_halaman_cek_status(): void
    {
        $target = $this->menunggu('Andi Pratama', ['email' => 'andi@contoh.com', 'no_hp' => '081234567803']);

        $this->actingAs($this->admin)->post("/admin/akun/{$target->id}/tolak", ['alasan' => 'Nomor HP tidak dapat dihubungi.']);
        auth()->logout();

        $this->followingRedirects()
            ->post('/status-pendaftaran', ['email' => 'andi@contoh.com', 'no_hp' => '081234567803'])
            ->assertSee('Ditolak')
            ->assertSee('Nomor HP tidak dapat dihubungi.');
    }
}
