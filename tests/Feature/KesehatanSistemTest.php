<?php

namespace Tests\Feature;

use App\Http\Middleware\CatatWaktuRespons;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\User;
use App\Support\KesehatanSistem;
use App\Support\PencatatWaktu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class KesehatanSistemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        PencatatWaktu::kosongkan();
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_hanya_admin_yang_bisa_membuka(): void
    {
        $this->get('/admin/kesehatan')->assertRedirect(route('login'));
        $this->get('/admin/kesehatan?partial=1')->assertRedirect(route('login'));

        $pelanggan = User::factory()->create();
        $this->actingAs($pelanggan)->get('/admin/kesehatan')->assertForbidden();
        $this->actingAs($pelanggan)->get('/admin/kesehatan?partial=1')->assertForbidden();

        $this->actingAs(User::factory()->menunggu()->create())->get('/admin/kesehatan')->assertRedirect();
    }

    // ---- halaman -------------------------------------------------------------------------------

    public function test_halaman_tampil_tanpa_error_dengan_semua_bagian(): void
    {
        $this->sebagaiAdmin()->get('/admin/kesehatan')
            ->assertOk()
            ->assertSee('Kesehatan sistem')
            ->assertSee('Database')->assertSee('Ruang disk')->assertSee('Ukuran storage')->assertSee('Memori PHP')->assertSee('Lingkungan')->assertSee('Waktu respons')
            ->assertSee('Log alert terbaru')
            ->assertSee('Periksa ulang')
            ->assertSee('pantauKesehatan', false)
            ->assertSee('/up', false)
            ->assertSee('PHP')->assertSee('Laravel')->assertSee('APP_ENV')->assertSee('APP_DEBUG')
            ->assertSee('memory_limit')
            ->assertSee('storage:link')
            ->assertSee('Jumlah baris per tabel');
    }

    public function test_bagian_database_menampilkan_koneksi_waktu_select_dan_jumlah_baris(): void
    {
        Menu::factory()->for(Kategori::factory())->count(3)->create();

        $this->sebagaiAdmin()->get('/admin/kesehatan')
            ->assertSee('Terhubung (sqlite)')
            ->assertSee('Waktu respons SELECT 1')
            ->assertSee('ms')
            ->assertSeeInOrder(['menu', '3']);
    }

    public function test_partial_hanya_mengembalikan_isi_tanpa_kerangka_halaman(): void
    {
        $respons = $this->sebagaiAdmin()->get('/admin/kesehatan?partial=1')->assertOk()->assertSee('Diperiksa pukul')->assertSee('Memori PHP');

        $this->assertStringNotContainsString('<html', $respons->getContent());
        $this->assertStringNotContainsString('Periksa ulang', $respons->getContent());
    }

    public function test_sidebar_menaut_ke_halaman_kesehatan(): void
    {
        $this->sebagaiAdmin()->get('/admin')->assertSee(route('admin.kesehatan'), false);
    }

    // ---- log alert -----------------------------------------------------------------------------

    public function test_baris_log_alert_ditampilkan_ter_escape_dan_dibatasi_20(): void
    {
        $dir = storage_path('framework/testing');
        @mkdir($dir, 0775, true);
        $baris = [];
        for ($i = 1; $i <= 25; $i++) {
            $baris[] = '['.now()->toDateTimeString()."] testing.ERROR: galat nomor {$i} <script>alert({$i})</script> {}";
        }
        file_put_contents("{$dir}/alert-".now()->toDateString().'.log', implode("\n", $baris)."\n");

        $respons = $this->sebagaiAdmin()->get('/admin/kesehatan')->assertOk();

        $respons->assertSee('galat nomor 25')->assertSee('galat nomor 6')->assertDontSee('galat nomor 5 ')
            ->assertDontSee('<script>alert(25)</script>', false)
            ->assertSee('&lt;script&gt;alert(25)&lt;/script&gt;', false);
        $this->assertSame(20, substr_count($respons->getContent(), 'testing.ERROR: galat nomor'));
    }

    public function test_tanpa_log_alert_menampilkan_keterangan_kosong(): void
    {
        $this->sebagaiAdmin()->get('/admin/kesehatan')->assertSee('Belum ada error yang tercatat.');
    }

    // ---- logika status -------------------------------------------------------------------------

    public function test_status_disk_ok_peringatan_dan_gagal(): void
    {
        $total = 100 * 1024 ** 3;

        $periksa = fn (float $bebasPersen) => (new KesehatanSistem(fn () => $total * $bebasPersen / 100, fn () => $total))->periksa()['bagian']['disk'];

        $this->assertSame('ok', $periksa(50)['status']);
        $this->assertSame('ok', $periksa(10)['status']);
        $this->assertSame('peringatan', $periksa(9.9)['status']);
        $this->assertSame('peringatan', $periksa(5)['status']);
        $this->assertSame('gagal', $periksa(2)['status']);
        $this->assertStringContainsString('menipis', $periksa(8)['ringkasan']);
        $this->assertStringContainsString('(9,0%)', $periksa(9)['baris'][0][1]);
    }

    public function test_disk_tidak_terbaca_menjadi_gagal(): void
    {
        $bagian = (new KesehatanSistem(fn () => false, fn () => false))->periksa()['bagian']['disk'];

        $this->assertSame('gagal', $bagian['status']);
    }

    public function test_status_umum_mengikuti_bagian_terburuk(): void
    {
        $total = 100 * 1024 ** 3;

        $this->assertSame('peringatan', (new KesehatanSistem(fn () => $total * 0.05, fn () => $total))->periksa()['status']);
        $this->assertSame('gagal', (new KesehatanSistem(fn () => $total * 0.01, fn () => $total))->periksa()['status']);
        $this->assertSame('ok', (new KesehatanSistem(fn () => $total * 0.5, fn () => $total))->periksa()['status']);
    }

    public function test_debug_menyala_di_production_adalah_peringatan(): void
    {
        config(['app.env' => 'production', 'app.debug' => true]);

        $bagian = (new KesehatanSistem)->periksa()['bagian']['lingkungan'];

        $this->assertSame('peringatan', $bagian['status']);
        $this->assertStringContainsString('APP_DEBUG menyala di production', $bagian['ringkasan']);

        config(['app.env' => 'production', 'app.debug' => false]);
        $this->assertStringNotContainsString('APP_DEBUG menyala', (new KesehatanSistem)->periksa()['bagian']['lingkungan']['ringkasan']);

        config(['app.env' => 'local', 'app.debug' => true]);
        $this->assertStringNotContainsString('APP_DEBUG menyala', (new KesehatanSistem)->periksa()['bagian']['lingkungan']['ringkasan']);
    }

    public function test_parse_memory_limit(): void
    {
        $k = new KesehatanSistem;

        $this->assertNull($k->bataMemori('-1'));
        $this->assertSame(128 * 1024 ** 2, $k->bataMemori('128M'));
        $this->assertSame(2 * 1024 ** 3, $k->bataMemori('2G'));
        $this->assertSame(512 * 1024, $k->bataMemori('512K'));
        $this->assertSame(1000, $k->bataMemori('1000'));
    }

    public function test_format_ukuran(): void
    {
        $k = new KesehatanSistem;

        $this->assertSame('512 B', $k->format(512));
        $this->assertSame('1,5 KB', $k->format(1536));
        $this->assertSame('2,0 MB', $k->format(2 * 1024 ** 2));
    }

    public function test_database_mati_menandai_bagian_gagal_tanpa_menjatuhkan_halaman(): void
    {
        $asal = config('database.default');
        config([
            'database.default' => 'mati',
            'database.connections.mati' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'x', 'username' => 'x', 'password' => 'x'],
        ]);
        DB::purge('mati');

        try {
            $hasil = (new KesehatanSistem)->periksa();
        } finally {
            config(['database.default' => $asal]);
            DB::purge('mati');
        }

        $this->assertSame('gagal', $hasil['bagian']['database']['status']);
        $this->assertSame('gagal', $hasil['status']);
        $this->assertSame('ok', $hasil['bagian']['memori']['status']);
    }

    // ---- waktu respons -------------------------------------------------------------------------

    public function test_middleware_mencatat_durasi_dan_ringkasan_menghitung_rata_rata_dan_terlambat(): void
    {
        PencatatWaktu::catat(100, 'GET', '/menu', 200);
        PencatatWaktu::catat(300, 'GET', '/pesanan', 200);
        PencatatWaktu::catat(2500, 'POST', '/checkout', 302);
        PencatatWaktu::catat(1800, 'GET', '/admin', 200);

        $r = PencatatWaktu::ringkasan();

        $this->assertSame(4, $r['jumlah']);
        $this->assertSame(1175.0, $r['rata']);
        $this->assertSame(2500.0, $r['tertinggi']);
        $this->assertSame(['/checkout', '/admin'], array_column($r['lambat'], 'jalur'));

        $this->sebagaiAdmin()->get('/admin/kesehatan')
            ->assertSee('Rata-rata (4 permintaan terakhir)')->assertSee('Permintaan terlambat terbaru')->assertSee('/checkout')->assertSee('2.500 ms')
            ->assertSee('Rata-rata respons di atas 500 ms');
    }

    public function test_hanya_100_sampel_terakhir_disimpan(): void
    {
        for ($i = 1; $i <= 130; $i++) {
            PencatatWaktu::catat($i, 'GET', "/x{$i}", 200);
        }

        $r = PencatatWaktu::ringkasan();

        $this->assertSame(100, $r['jumlah']);
        $this->assertSame(130.0, $r['tertinggi']);
        $this->assertSame(80.5, $r['rata']); // rata-rata 31..130
    }

    public function test_request_web_biasa_tercatat_oleh_middleware(): void
    {
        $this->get('/menu')->assertOk();

        // Dalam test terminate() dijalankan setelah respons; sampel pertama berasal dari permintaan di atas.
        $r = PencatatWaktu::ringkasan();
        $this->assertGreaterThanOrEqual(1, $r['jumlah']);
    }

    public function test_middleware_tidak_mencatat_refresh_otomatis_halaman_kesehatan(): void
    {
        $middleware = new CatatWaktuRespons;

        $partial = Request::create('/admin/kesehatan', 'GET', ['partial' => 1], [], [], ['REQUEST_TIME_FLOAT' => microtime(true) - 0.5]);
        $middleware->terminate($partial, new Response('', 200));
        $this->assertSame(0, PencatatWaktu::ringkasan()['jumlah']);

        $biasa = Request::create('/menu', 'GET', [], [], [], ['REQUEST_TIME_FLOAT' => microtime(true) - 0.5]);
        $middleware->terminate($biasa, new Response('', 200));
        $r = PencatatWaktu::ringkasan();
        $this->assertSame(1, $r['jumlah']);
        $this->assertGreaterThan(400, $r['rata']);
    }

    public function test_belum_ada_sampel_menampilkan_keterangan(): void
    {
        $bagian = (new KesehatanSistem)->periksa()['bagian']['respons'];

        $this->assertSame('ok', $bagian['status']);
        $this->assertSame('Belum ada permintaan yang tercatat.', $bagian['ringkasan']);
    }

    public function test_jumlah_query_halaman_kesehatan_tetap_wajar(): void
    {
        DB::enableQueryLog();
        $this->sebagaiAdmin()->get('/admin/kesehatan')->assertOk();

        // Banyak tabel dihitung satu per satu (COUNT per tabel) ditambah beberapa query lain; batas atas mencegah ledakan.
        $this->assertLessThan(60, count(DB::getQueryLog()));
    }

    // ---- debugbar ------------------------------------------------------------------------------

    public function test_debugbar_hanya_di_require_dev_dan_aktif_hanya_lokal_dengan_debug(): void
    {
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);

        $this->assertArrayHasKey('barryvdh/laravel-debugbar', $composer['require-dev']);
        $this->assertArrayNotHasKey('barryvdh/laravel-debugbar', $composer['require']);

        $konfigurasi = file_get_contents(config_path('debugbar.php'));
        $this->assertStringContainsString("env('APP_ENV') === 'local'", $konfigurasi);
        $this->assertFalse((bool) config('debugbar.enabled'), 'Di lingkungan testing debugbar harus mati.');
    }
}
