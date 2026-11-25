<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use App\Support\GalatKoneksi;
use App\Support\PesanGalat;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HalamanGalatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rute pembantu untuk memicu tiap kode galat dan jenis exception.
        Route::middleware('web')->group(function () {
            Route::get('/__galat/{kode}', fn (int $kode) => abort($kode))->whereNumber('kode');
            Route::get('/__galat-pesan', fn () => abort(422, 'Tidak ada kolom yang diubah.'));
            Route::get('/__galat-meledak', fn () => throw new \RuntimeException('rahasia internal: kata sandi db = hunter2'));
            Route::get('/__galat-sql', fn () => DB::select('select * from tabel_yang_tidak_ada'));
            Route::get('/__galat-validasi', fn (Request $r) => $r->validate(['x' => 'required']));
        });
    }

    private string $koneksiAsal;

    protected function tearDown(): void
    {
        // Pulihkan koneksi bawaan sebelum RefreshDatabase membatalkan transaksinya (bila test mematikan database).
        if (isset($this->koneksiAsal)) {
            config(['database.default' => $this->koneksiAsal]);
            DB::purge('mati');
        }

        parent::tearDown();
    }

    // ---- halaman error -------------------------------------------------------------------------

    public function test_404_kustom_tampil(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Ke beranda')
            ->assertSee('Lihat menu')
            ->assertSee('history.back()', false)
            ->assertDontSee('Whoops')->assertDontSee('Not Found');
    }

    public function test_slug_atau_kode_yang_tidak_ada_juga_memakai_404_kustom(): void
    {
        $this->get('/pengumuman/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->actingAs(User::factory()->create())->get('/pesanan/KRK-000000-9999')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_403_kustom_tampil_dengan_tombol_sesuai_peran(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')
            ->assertForbidden()->assertSee('403')->assertSee('Akses ditolak')->assertSee('Ke daftar menu')
            ->assertDontSee('This action is unauthorized');

        $this->actingAs(User::factory()->admin()->create())->get('/checkout')
            ->assertForbidden()->assertSee('Ke dashboard admin');
    }

    public static function kodeGalat(): array
    {
        return [
            '403' => [403, 'Akses ditolak'],
            '404' => [404, 'Halaman tidak ditemukan'],
            '419' => [419, 'Sesi halaman sudah habis'],
            '429' => [429, 'Terlalu banyak percobaan'],
            '500' => [500, 'Terjadi kesalahan di server'],
            '503' => [503, 'Layanan sedang tidak tersedia'],
        ];
    }

    #[DataProvider('kodeGalat')]
    public function test_setiap_kode_galat_punya_halaman_kustom_berbahasa_indonesia(int $kode, string $judul): void
    {
        $this->get("/__galat/{$kode}")
            ->assertStatus($kode)
            ->assertSee((string) $kode)
            ->assertSee($judul)
            ->assertSee('<h1', false)
            ->assertSee('Ke beranda')
            ->assertDontSee('Whoops')->assertDontSee('Server Error')->assertDontSee('Too Many Requests');
    }

    public function test_419_menyarankan_muat_ulang_dan_429_menyebut_detik(): void
    {
        $this->get('/__galat/419')->assertSee('Muat ulang halaman')->assertSee('kedaluwarsa');
        $this->get('/__galat/429')->assertSee('detik');
    }

    public function test_halaman_error_berdiri_sendiri_tanpa_session_auth_atau_database(): void
    {
        // Halaman 500, 503, dan database dipakai saat database atau session mati, jadi sumbernya tidak boleh memanggil
        // fitur yang bergantung pada keduanya.
        $berkas = ['components/layouts/galat', 'errors/500', 'errors/503', 'errors/database', 'errors/404', 'errors/419', 'errors/429', 'errors/_tombol'];

        foreach ($berkas as $b) {
            $isi = file_get_contents(resource_path("views/{$b}.blade.php"));

            foreach (['csrf_token', 'session(', 'auth()', '@auth', 'Auth::', 'DB::', '::query(', '::find(', 'route('] as $terlarang) {
                $this->assertStringNotContainsString($terlarang, $isi, "{$b} tidak boleh memakai {$terlarang}");
            }
        }
    }

    public function test_halaman_error_tidak_membocorkan_detail_exception(): void
    {
        config(['app.debug' => false]);

        $this->get('/__galat-meledak')
            ->assertStatus(500)
            ->assertSee('Terjadi kesalahan di server')
            ->assertDontSee('hunter2')->assertDontSee('RuntimeException')->assertDontSee('rahasia internal');
    }

    // ---- database tidak bisa dihubungi ---------------------------------------------------------

    private function matikanDatabase(): void
    {
        // Menunjuk koneksi mysql ke port yang tidak ada: sama seperti MySQL yang mati (galat 2002 connection refused).
        $this->koneksiAsal = config('database.default');
        config([
            'database.default' => 'mati',
            'database.connections.mati' => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'lsp_rahasia', 'username' => 'pengguna_rahasia', 'password' => 'sandi_rahasia',
                'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci',
            ],
        ]);
        DB::purge('mati');
    }

    public function test_database_mati_menampilkan_503_khusus_tanpa_stack_trace(): void
    {
        $this->matikanDatabase();

        $this->get('/menu')
            ->assertStatus(503)
            ->assertSee('Database tidak dapat dihubungi')
            ->assertSee('Coba lagi')
            ->assertDontSee('SQLSTATE')->assertDontSee('Stack trace')->assertDontSee('PDOException')->assertDontSee('QueryException')
            ->assertDontSee('lsp_rahasia')->assertDontSee('pengguna_rahasia')->assertDontSee('sandi_rahasia')->assertDontSee('127.0.0.1');
    }

    public function test_database_mati_pada_permintaan_json_membalas_message_503(): void
    {
        $this->matikanDatabase();

        $this->postJson('/keranjang/tambah', ['menu_id' => 1])
            ->assertStatus(503)
            ->assertExactJson(['message' => 'Database tidak dapat dihubungi. Coba lagi beberapa saat lagi.']);
    }

    public function test_kesalahan_query_biasa_bukan_koneksi_tetap_500_bukan_503_database(): void
    {
        config(['app.debug' => false]);

        $this->get('/__galat-sql')->assertStatus(500)->assertDontSee('Database tidak dapat dihubungi');
    }

    public function test_pengenal_galat_koneksi(): void
    {
        $koneksi = new PDOException('SQLSTATE[HY000] [2002] Connection refused');
        $koneksi->errorInfo = ['HY000', 2002, 'Connection refused'];
        $this->assertTrue(GalatKoneksi::karena($koneksi));

        $dibungkus = new QueryException('mysql', 'select 1', [], $koneksi);
        $this->assertTrue(GalatKoneksi::karena($dibungkus));

        $akses = new PDOException('SQLSTATE[HY000] [1045] Access denied for user');
        $this->assertTrue(GalatKoneksi::karena($akses));

        $sintaks = new PDOException('SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error');
        $sintaks->errorInfo = ['42000', 1064, 'syntax'];
        $this->assertFalse(GalatKoneksi::karena($sintaks));
        $this->assertFalse(GalatKoneksi::karena(new QueryException('mysql', 'select', [], $sintaks)));
        $this->assertFalse(GalatKoneksi::karena(new \RuntimeException('lainnya')));
    }

    // ---- permintaan JSON -----------------------------------------------------------------------

    public function test_json_404_dan_403_berbentuk_message_indonesia(): void
    {
        $this->getJson('/halaman-tidak-ada')->assertNotFound()->assertExactJson(['message' => PesanGalat::untukStatus(404)]);
        $this->getJson('/__galat/403')->assertForbidden()->assertExactJson(['message' => PesanGalat::untukStatus(403)]);
        $this->getJson('/__galat/429')->assertStatus(429)->assertJsonPath('message', PesanGalat::untukStatus(429));
        $this->getJson('/__galat/419')->assertStatus(419)->assertJsonPath('message', PesanGalat::untukStatus(419));
    }

    public function test_json_500_tidak_membocorkan_detail_dan_tanpa_trace(): void
    {
        config(['app.debug' => false]);

        $respons = $this->getJson('/__galat-meledak')->assertStatus(500)->assertExactJson(['message' => PesanGalat::untukStatus(500)]);
        $this->assertStringNotContainsString('hunter2', $respons->getContent());
        $this->assertStringNotContainsString('trace', $respons->getContent());
    }

    public function test_json_pesan_khusus_dari_abort_dipertahankan(): void
    {
        $this->getJson('/__galat-pesan')->assertStatus(422)->assertExactJson(['message' => 'Tidak ada kolom yang diubah.']);
    }

    public function test_json_tanpa_login_dan_model_tidak_ada(): void
    {
        $this->getJson('/pesanan/KRK-000000-9999/status')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/pesanan/KRK-000000-9999/status')->assertNotFound()->assertExactJson(['message' => PesanGalat::untukStatus(404)]);
        $this->actingAs(User::factory()->admin()->create())->getJson('/admin/menunggu')->assertOk();
    }

    public function test_json_galat_validasi_tetap_berbentuk_errors(): void
    {
        $this->getJson('/__galat-validasi')->assertStatus(422)->assertJsonValidationErrors('x');
    }

    // ---- unggahan terlalu besar ----------------------------------------------------------------

    public function test_unggahan_terlalu_besar_mengembalikan_ke_form_dengan_parameter_toast(): void
    {
        $permintaan = Request::create('/admin/pengumuman', 'POST');
        $permintaan->headers->set('referer', url('/admin/pengumuman/create'));

        $respons = $this->app->make(ExceptionHandler::class)->render($permintaan, new PostTooLargeException);

        $this->assertTrue($respons->isRedirect(url('/admin/pengumuman/create').'?galat=unggahan-terlalu-besar'));
    }

    public function test_unggahan_terlalu_besar_json_413(): void
    {
        $permintaan = Request::create('/admin/pengumuman', 'POST');
        $permintaan->headers->set('Accept', 'application/json');

        $respons = $this->app->make(ExceptionHandler::class)->render($permintaan, new PostTooLargeException);

        $this->assertSame(413, $respons->getStatusCode());
        $this->assertSame(['message' => PesanGalat::UNGGAHAN_TERLALU_BESAR], json_decode($respons->getContent(), true));
    }

    public function test_toast_menampilkan_pesan_unggahan_terlalu_besar_dari_parameter_url(): void
    {
        $this->get('/pengumuman?galat=unggahan-terlalu-besar')->assertSee('terlalu besar sehingga ditolak server');
        // Nilai lain diabaikan dan teks tidak pernah diambil dari URL.
        $this->get('/pengumuman?galat=%3Cscript%3Ealert(1)%3C/script%3E')->assertDontSee('<script>alert(1)', false)->assertDontSee('terlalu besar sehingga ditolak');
    }

    // ---- ringkasan galat validasi --------------------------------------------------------------

    public function test_ringkasan_galat_tampil_di_atas_form_dengan_role_alert(): void
    {
        $this->from('/daftar')->post('/daftar', [])->assertRedirect('/daftar');

        $this->get('/daftar')
            ->assertSee('role="alert"', false)
            ->assertSee('isian yang perlu diperbaiki')
            ->assertSee('href="#name"', false)
            ->assertSee('href="#email"', false);
    }

    public function test_ringkasan_galat_menghitung_jumlah_isian(): void
    {
        $this->from('/daftar')->post('/daftar', ['name' => 'Budi Santoso']);

        // Nama sudah diisi, jadi yang salah adalah kolom lain (email, nomor HP, kata sandi): jumlahnya dibaca dari halaman.
        $halaman = $this->get('/daftar')->assertSee('isian yang perlu diperbaiki')->getContent();

        $this->assertSame(1, preg_match('/Ada (\d+) isian yang perlu diperbaiki/', $halaman, $cocok));
        $this->assertGreaterThanOrEqual(3, (int) $cocok[1]);
        $this->assertDoesNotMatchRegularExpression('/href="#name"/', $halaman);
    }

    public function test_tanpa_galat_tidak_ada_ringkasan(): void
    {
        $this->get('/daftar')->assertDontSee('isian yang perlu diperbaiki');
    }

    public function test_ringkasan_galat_di_form_akun_dibatasi_kolom_form_itu(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/akun')->put('/akun/kata-sandi', ['current_password' => 'salah-sekali', 'password' => 'a', 'password_confirmation' => 'b']);
        $respons = $this->get('/akun');

        // Hanya form kata sandi yang punya ringkasan; form data diri tidak.
        $this->assertSame(1, substr_count($respons->getContent(), 'isian yang perlu diperbaiki'));
    }

    public function test_ringkasan_galat_ada_di_form_utama_admin_dan_pembayaran(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->from('/admin/pengumuman/create')->post('/admin/pengumuman', ['aksi' => 'terbit']);
        $this->get('/admin/pengumuman/create')->assertSee('isian yang perlu diperbaiki')->assertSee('href="#judul"', false);

        $this->from('/admin/menu/create')->post('/admin/menu', []);
        $this->get('/admin/menu/create')->assertSee('isian yang perlu diperbaiki')->assertSee('href="#nama"', false);

        $this->assertDatabaseCount('pengumuman', 0);
        $this->assertNull(Pengumuman::query()->first());
    }
}
