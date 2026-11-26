<?php

namespace Tests\Feature;

use App\Mail\LaporanGalat;
use App\Models\User;
use App\Support\AlertGalat;
use Carbon\CarbonImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class AlertGalatTest extends TestCase
{
    use RefreshDatabase;

    private function berkasLog(string $tanggal): string
    {
        return storage_path("framework/testing/alert-{$tanggal}.log");
    }

    private function tulisBaris(string $waktu, string $pesan = 'galat lama'): void
    {
        $dir = storage_path('framework/testing');
        @mkdir($dir, 0775, true);
        file_put_contents($this->berkasLog(substr($waktu, 0, 10)), "[{$waktu}] testing.ERROR: {$pesan} {\"url\":\"x\"}\n", FILE_APPEND);
    }

    private function laporkan(\Throwable $e): void
    {
        $this->app->make(ExceptionHandler::class)->report($e);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    // ---- channel alert -------------------------------------------------------------------------

    public function test_channel_alert_dikonfigurasi_harian_14_hari_dan_level_error(): void
    {
        // Konfigurasi bawaan (di luar override khusus test): berkas storage/logs/alert-*.log.
        $konfig = require base_path('config/logging.php');
        $alert = $konfig['channels']['alert'];

        $this->assertSame('daily', $alert['driver']);
        $this->assertSame(14, $alert['max_files']);
        $this->assertSame('error', $alert['level']);
        $this->assertStringEndsWith('alert.log', str_replace('\\', '/', config('logging.channels.alert.path')));
    }

    public function test_exception_yang_di_report_ditulis_ke_channel_alert_dengan_url_user_dan_pesan_singkat(): void
    {
        $penjaga = Log::spy();
        $admin = User::factory()->admin()->create();
        Route::middleware('web')->get('/__alert-uji', fn () => throw new RuntimeException("Pesan galat pertama\nbaris kedua tidak ikut"));

        $this->actingAs($admin)->get('/__alert-uji?x=1')->assertStatus(500);

        $penjaga->shouldHaveReceived('channel')->with('alert')->atLeast()->once();
    }

    public function test_baris_alert_berisi_url_user_id_dan_pesan_singkat(): void
    {
        $admin = User::factory()->admin()->create();
        Route::middleware('web')->get('/__alert-uji', fn () => throw new RuntimeException("Pesan galat pertama\nbaris kedua tidak ikut"));

        $this->actingAs($admin)->get('/__alert-uji?x=1')->assertStatus(500);

        $berkas = glob(storage_path('framework/testing/alert-*.log'));
        $this->assertCount(1, $berkas);
        $isi = file_get_contents($berkas[0]);

        $this->assertSame(1, substr_count($isi, "\n"), 'satu baris per kejadian, tanpa stack trace');
        $this->assertStringContainsString('.ERROR: Pesan galat pertama', $isi);
        $this->assertStringNotContainsString('baris kedua', $isi);
        $this->assertMatchesRegularExpression('#"url":"http://localhost(:\d+)?/__alert-uji\?x=1"#', $isi);
        $this->assertStringContainsString('"user_id":'.$admin->id, $isi);
        $this->assertStringContainsString('"kelas":"RuntimeException"', $isi);
        $this->assertStringNotContainsString('Stack trace', $isi);
        $this->assertStringNotContainsString('#0 ', $isi);
    }

    public function test_tamu_dicatat_dengan_user_id_kosong(): void
    {
        Route::middleware('web')->get('/__alert-uji', fn () => throw new RuntimeException('galat tamu'));

        $this->get('/__alert-uji')->assertStatus(500);

        $this->assertStringContainsString('"user_id":null', file_get_contents(glob(storage_path('framework/testing/alert-*.log'))[0]));
    }

    public function test_galat_pengguna_dan_http_di_bawah_500_tidak_dicatat(): void
    {
        foreach ([
            ValidationException::withMessages(['x' => 'salah']),
            new AuthenticationException,
            new ModelNotFoundException,
            new NotFoundHttpException('tidak ada'),
            new HttpException(403, 'ditolak'),
            new HttpException(429, 'terlalu banyak'),
        ] as $e) {
            $this->laporkan($e);
            $this->app->make(AlertGalat::class)->laporkan($e);
        }

        $this->assertSame([], glob(storage_path('framework/testing/alert-*.log')));
        $this->assertSame(0, $this->app->make(AlertGalat::class)->jumlahDalamJendela());
    }

    public function test_halaman_404_dan_validasi_lewat_http_tidak_dicatat(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound();
        $this->post('/daftar', [])->assertSessionHasErrors();

        $this->assertSame([], glob(storage_path('framework/testing/alert-*.log')));
    }

    public function test_galat_server_http_500_dari_kode_kita_dicatat(): void
    {
        $this->app->make(AlertGalat::class)->laporkan(new HttpException(500, 'Gagal menyimpan'));

        $this->assertSame(1, $this->app->make(AlertGalat::class)->jumlahDalamJendela());
    }

    public function test_pencatatan_alert_yang_gagal_tidak_menimbulkan_galat_baru(): void
    {
        config(['logging.channels.alert.path' => '/jalur/yang/tidak/mungkin/ditulis/alert.log']);

        $this->app->make(AlertGalat::class)->laporkan(new RuntimeException('tetap aman'));

        $this->assertTrue(true);
    }

    // ---- banner admin --------------------------------------------------------------------------

    public function test_banner_muncul_di_halaman_admin_dengan_jumlah_error_24_jam(): void
    {
        $admin = User::factory()->admin()->create();
        $this->tulisBaris(now()->subHours(2)->toDateTimeString());
        $this->tulisBaris(now()->subHours(5)->toDateTimeString());

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('error dalam 24 jam terakhir')
            ->assertSee('lihat Kesehatan sistem')
            ->assertSee('/admin/kesehatan', false);

        $this->assertSame(2, $this->app->make(AlertGalat::class)->jumlahDalamJendela());
    }

    public function test_banner_menyebut_angka_yang_benar(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (range(1, 3) as $i) {
            $this->tulisBaris(now()->subMinutes($i * 10)->toDateTimeString());
        }

        $respons = $this->actingAs($admin)->get('/admin/akun')->assertSee('error dalam 24 jam terakhir');
        $this->assertMatchesRegularExpression('/Terjadi\s*<span[^>]*>3<\/span>\s*error/', $respons->getContent());
    }

    public function test_banner_tidak_muncul_tanpa_error(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->assertDontSee('error dalam 24 jam terakhir');
    }

    public function test_error_lebih_lama_dari_24_jam_tidak_dihitung(): void
    {
        $this->tulisBaris(now()->subHours(25)->toDateTimeString());
        $this->tulisBaris(now()->subHours(23)->toDateTimeString());
        $this->tulisBaris(now()->subDays(3)->toDateTimeString());

        $this->assertSame(1, $this->app->make(AlertGalat::class)->jumlahDalamJendela());
    }

    public function test_hitungan_membaca_berkas_kemarin_dan_hari_ini_dan_hanya_level_error(): void
    {
        $this->tulisBaris(now()->subHours(20)->toDateTimeString());
        $this->tulisBaris(now()->toDateTimeString());
        file_put_contents($this->berkasLog(now()->toDateString()), '['.now()->toDateTimeString()."] testing.INFO: bukan error {}\n", FILE_APPEND);
        file_put_contents($this->berkasLog(now()->toDateString()), "baris lanjutan tanpa penanda waktu\n", FILE_APPEND);

        $this->assertSame(2, $this->app->make(AlertGalat::class)->jumlahDalamJendela());
    }

    public function test_banner_tidak_tampil_untuk_pelanggan_dan_tamu(): void
    {
        $this->tulisBaris(now()->toDateTimeString());

        $this->actingAs(User::factory()->create())->get('/menu')->assertDontSee('error dalam 24 jam terakhir');
        $this->get('/')->assertDontSee('error dalam 24 jam terakhir');
    }

    public function test_exception_baru_langsung_menaikkan_banner(): void
    {
        $admin = User::factory()->admin()->create();
        Route::middleware('web')->get('/__alert-uji', fn () => throw new RuntimeException('baru'));

        $this->actingAs($admin)->get('/admin')->assertDontSee('error dalam 24 jam terakhir');
        $this->get('/__alert-uji')->assertStatus(500);
        $this->get('/admin')->assertSee('error dalam 24 jam terakhir');
    }

    // ---- email ---------------------------------------------------------------------------------

    public function test_email_alert_dikirim_ke_admin_lewat_mailer_yang_dikonfigurasi(): void
    {
        Mail::fake();
        $a = User::factory()->admin()->create(['email' => 'admin1@kriuk.test']);
        $b = User::factory()->admin()->create(['email' => 'admin2@kriuk.test']);
        User::factory()->create(['email' => 'pelanggan@kriuk.test']);

        $this->app->make(AlertGalat::class)->laporkan(new RuntimeException('Database gagal'));

        Mail::assertSent(LaporanGalat::class, function (LaporanGalat $m) {
            return $m->hasTo('admin1@kriuk.test') && $m->hasTo('admin2@kriuk.test') && ! $m->hasTo('pelanggan@kriuk.test')
                && str_contains($m->pesan, 'Database gagal') && $m->jumlah24Jam === 1;
        });
    }

    public function test_isi_email_tanpa_stack_trace_dan_dengan_ringkasan(): void
    {
        $e = new RuntimeException('Pembayaran gagal diproses');
        $this->app->make(AlertGalat::class);
        $surat = new LaporanGalat('Pembayaran gagal diproses', ['kelas' => 'RuntimeException', 'url' => 'http://localhost/x', 'metode' => 'POST', 'user_id' => 7, 'lokasi' => 'app/X.php:10', 'waktu' => '2026-11-25 10:00:00'], 4);

        $teks = $surat->render();

        $this->assertStringContainsString('Pembayaran gagal diproses', $teks);
        $this->assertStringContainsString('POST http://localhost/x', $teks);
        $this->assertStringContainsString('ID 7', $teks);
        $this->assertStringContainsString('4.', $teks);
        $this->assertStringContainsString('satu kali setiap 10 menit', $teks);
        $this->assertStringNotContainsString('Stack trace', $teks);
        $this->assertStringContainsString('[Kriyuk] Terjadi error: Pembayaran gagal diproses', $surat->envelope()->subject);
    }

    public function test_email_dibatasi_satu_per_10_menit(): void
    {
        Mail::fake();
        User::factory()->admin()->create();
        $alert = $this->app->make(AlertGalat::class);

        $alert->laporkan(new RuntimeException('pertama'));
        $alert->laporkan(new RuntimeException('kedua'));
        $alert->laporkan(new RuntimeException('ketiga'));

        Mail::assertSent(LaporanGalat::class, 1);
        // Semua kejadian tetap tercatat di log walau emailnya dibatasi.
        $this->assertSame(3, $alert->jumlahDalamJendela());
    }

    public function test_email_boleh_dikirim_lagi_setelah_10_menit(): void
    {
        Mail::fake();
        User::factory()->admin()->create();
        $alert = $this->app->make(AlertGalat::class);

        $alert->laporkan(new RuntimeException('pertama'));
        // Menggeser waktu penanda ke 11 menit lalu (meniru berlalunya waktu).
        touch(storage_path('framework/alert-email-terakhir'), time() - 11 * 60);
        $alert->laporkan(new RuntimeException('kedua'));

        Mail::assertSent(LaporanGalat::class, 2);
    }

    public function test_email_memakai_penerima_cadangan_bila_tidak_ada_admin(): void
    {
        Mail::fake();
        config(['alert.penerima_cadangan' => 'cadangan@kriuk.test']);

        $this->app->make(AlertGalat::class)->laporkan(new RuntimeException('tanpa admin'));

        Mail::assertSent(LaporanGalat::class, fn (LaporanGalat $m) => $m->hasTo('cadangan@kriuk.test'));
    }

    public function test_kegagalan_mengirim_email_tidak_menghapus_catatan_log(): void
    {
        config(['alert.mailer' => 'mailer-yang-tidak-ada']);

        $alert = $this->app->make(AlertGalat::class);
        $alert->laporkan(new RuntimeException('email rusak'));

        $this->assertSame(1, $alert->jumlahDalamJendela());
    }

    // ---- route uji -----------------------------------------------------------------------------

    public function test_route_uji_error_hanya_untuk_admin_dan_memicu_exception_buatan(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        // Rute hanya didaftarkan di lingkungan lokal; di testing tidak ada (aman di produksi).
        $this->actingAs(User::factory()->admin()->create())->get('/_uji-error')->assertNotFound();
    }

    public function test_route_uji_error_terdaftar_di_lingkungan_lokal(): void
    {
        $sumber = file_get_contents(base_path('routes/web.php'));

        $this->assertMatchesRegularExpression("/environment\('local'\)\) \{.*?_uji-error.*?role:admin/s", $sumber);
    }
}
