<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\AsalAman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Pengujian hasil audit keamanan dan performa (Langkah 35); ringkasan audit ada di docs/AUDIT.md. */
class AuditKeamananTest extends TestCase
{
    use RefreshDatabase;

    // ---- header keamanan -----------------------------------------------------------------------

    public function test_semua_respons_web_membawa_header_keamanan(): void
    {
        foreach (['/', '/menu', '/masuk', '/halaman-tidak-ada'] as $url) {
            $this->get($url)
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        }

        $this->actingAs(User::factory()->admin()->create())->getJson('/admin/menunggu')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_hsts_hanya_dikirim_lewat_https(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    // ---- open redirect -------------------------------------------------------------------------

    public static function asalMencurigakan(): array
    {
        return [
            'situs lain' => ['http://penyerang.example/halaman'],
            'domain diawali host kita' => ['http://localhost.penyerang.example/x'],
            'host kita sebagai userinfo' => ['http://localhost@penyerang.example/x'],
            'protokol relatif' => ['//penyerang.example/x'],
            'backslash' => ['/\\penyerang.example'],
            'skema javascript' => ['javascript:alert(1)'],
            'skema data' => ['data:text/html,x'],
            'bukan url' => ['///\\\\bukan-url'],
        ];
    }

    #[DataProvider('asalMencurigakan')]
    public function test_asal_aman_menolak_referer_dari_luar_situs(string $referer): void
    {
        $permintaan = Request::create('http://localhost/keranjang/tambah', 'POST');
        $permintaan->headers->set('referer', $referer);

        $this->assertSame('http://localhost/keranjang', AsalAman::url($permintaan, 'http://localhost/keranjang'));
    }

    public function test_asal_aman_menerima_referer_dari_situs_sendiri(): void
    {
        $permintaan = Request::create('http://localhost/keranjang/tambah', 'POST');
        $permintaan->headers->set('referer', 'http://localhost/menu?kategori=burger');
        $this->assertSame('http://localhost/menu?kategori=burger', AsalAman::url($permintaan, 'http://localhost/keranjang'));

        $tanpa = Request::create('http://localhost/keranjang/tambah', 'POST');
        $this->assertSame('http://localhost/keranjang', AsalAman::url($tanpa, 'http://localhost/keranjang'));
    }

    public function test_form_keranjang_tanpa_javascript_tidak_mengalihkan_ke_situs_lain(): void
    {
        $menu = Menu::factory()->for(Kategori::factory())->create();

        $this->withHeader('Referer', 'http://penyerang.example/perangkap')
            ->post('/keranjang/tambah', ['menu_id' => $menu->id])
            ->assertRedirect(route('keranjang'));

        $this->withHeader('Referer', 'http://penyerang.example/perangkap')
            ->post('/keranjang/tambah', ['menu_id' => 'bukan-angka'])
            ->assertRedirect(route('keranjang'));
    }

    // ---- rate limit ----------------------------------------------------------------------------

    public function test_pendaftaran_dibatasi_10_per_menit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar', [])->assertStatus(302);
        }

        $this->post('/daftar', [])->assertStatus(429)->assertSee('Terlalu banyak percobaan');
    }

    public function test_checkout_dan_pembayaran_dibatasi_10_per_menit(): void
    {
        $pelanggan = User::factory()->create();
        $this->actingAs($pelanggan);

        for ($i = 0; $i < 10; $i++) {
            $this->post('/checkout', [])->assertStatus(302);
        }
        $this->post('/checkout', [])->assertStatus(429);
    }

    public function test_endpoint_keranjang_dibatasi_120_per_menit(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->postJson('/keranjang/tambah', ['menu_id' => 999999])->assertStatus(422);
        }

        $this->postJson('/keranjang/tambah', ['menu_id' => 999999])->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.');
    }

    // ---- mass assignment, SQL, XSS: pemeriksaan struktural -------------------------------------

    public function test_kolom_peran_dan_status_akun_tidak_bisa_diisi_massal(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@x.test', 'no_hp' => '081234567890', 'password' => 'rahasia123',
            'role' => 'admin', 'status_akun' => 'diterima', 'diverifikasi_oleh' => 1, 'catatan_verifikasi' => 'x']);

        $this->assertNull($user->getAttributes()['role'] ?? null);
        $this->assertNull($user->getAttributes()['status_akun'] ?? null);
        $this->assertNull($user->getAttributes()['diverifikasi_oleh'] ?? null);
    }

    public function test_tidak_ada_kode_yang_meneruskan_seluruh_input_request_ke_model(): void
    {
        $berkas = array_merge(glob(app_path('Http/Controllers/*.php')), glob(app_path('Http/Controllers/Admin/*.php')), glob(app_path('Http/Requests/*.php')), glob(app_path('Support/*.php')));
        $terlarang = [];

        foreach ($berkas as $b) {
            $isi = file_get_contents($b);

            if (preg_match('/(create|update|fill|forceFill)\(\s*\$(request|this)->(all|input)\(\s*\)/', $isi) || str_contains($isi, 'Model::unguard')) {
                $terlarang[] = basename($b);
            }
        }

        $this->assertSame([], $terlarang, 'Berkas meneruskan seluruh input ke model: '.implode(', ', $terlarang));
    }

    public function test_view_tidak_memakai_output_mentah_kecuali_ikon_dari_berkas_lokal(): void
    {
        $mentah = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $berkas) {
            if (str_contains(file_get_contents($berkas->getPathname()), '{!!')) {
                $mentah[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $berkas->getPathname());
            }
        }

        // Satu-satunya: ikon Lucide (SVG dari node_modules, nama divalidasi regex), bukan data pengguna.
        $this->assertSame(['components'.DIRECTORY_SEPARATOR.'icon.blade.php'], $mentah);
    }

    public function test_kode_aplikasi_tidak_menyusun_sql_dari_string_variabel(): void
    {
        $pelanggar = [];

        foreach (['Http', 'Support', 'Queries', 'Models'] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path($folder), \FilesystemIterator::SKIP_DOTS)) as $berkas) {
                $isi = file_get_contents($berkas->getPathname());

                // whereRaw, selectRaw, orderByRaw, DB::raw, DB::statement dengan variabel atau penyambungan di dalamnya.
                if (preg_match('/(whereRaw|selectRaw|orderByRaw|havingRaw|DB::raw|DB::statement|DB::unprepared)\([^)]*(\$|\.\s*\$|"\s*\.)/', $isi)) {
                    $pelanggar[] = basename($berkas->getPathname());
                }
            }
        }

        $this->assertSame([], $pelanggar, 'SQL mentah dengan variabel: '.implode(', ', $pelanggar));
    }

    // ---- password dan sesi ---------------------------------------------------------------------

    public function test_kata_sandi_disimpan_ter_hash_dan_tidak_sama_dengan_aslinya(): void
    {
        $this->post('/daftar', ['name' => 'Rina Marlina', 'email' => 'rina@contoh.com', 'no_hp' => '081234567890', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);

        $user = User::where('email', 'rina@contoh.com')->firstOrFail();

        $this->assertNotSame('rahasia123', $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertContains(Hash::info($user->password)['algoName'], ['bcrypt', 'argon2i', 'argon2id']);
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_cookie_sesi_httponly_dan_samesite(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertContains(config('session.same_site'), ['lax', 'strict']);
    }

    // ---- indeks dan kueri performa -------------------------------------------------------------

    public function test_indeks_hasil_audit_performa_ada(): void
    {
        $pesanan = collect(Schema::getIndexes('pesanan'))->pluck('name')->all();
        $pembayaran = collect(Schema::getIndexes('pembayaran'))->pluck('name')->all();

        foreach (['pesanan_created_at_index', 'pesanan_status_created_at_index', 'pesanan_user_id_created_at_index', 'pesanan_status_index', 'pesanan_kode_unique'] as $nama) {
            $this->assertContains($nama, $pesanan);
        }
        foreach (['pembayaran_status_created_at_index', 'pembayaran_status_index'] as $nama) {
            $this->assertContains($nama, $pembayaran);
        }
    }

    public function test_filter_tanggal_admin_membandingkan_kolom_langsung_bukan_lewat_fungsi(): void
    {
        $admin = User::factory()->admin()->create();
        Pesanan::factory()->denganDetail()->create(['created_at' => '2026-11-10 10:00:00']);

        DB::enableQueryLog();
        $this->actingAs($admin)->get('/admin/pesanan?status=semua&dari=2026-11-01&sampai=2026-11-25')->assertOk();

        // Kueri daftar (SELECT dengan limit) memuat syarat tanggal.
        $sql = collect(DB::getQueryLog())->pluck('query')->first(fn ($q) => str_contains($q, 'from "pesanan"') && str_contains($q, 'limit') && str_contains($q, 'created_at'));

        $this->assertNotNull($sql);
        $this->assertStringNotContainsString('strftime', $sql, 'whereDate membungkus kolom dengan fungsi dan mematikan indeks');
        $this->assertStringContainsString('"created_at" >= ?', $sql);
        $this->assertStringContainsString('"created_at" < ?', $sql);
    }

    public function test_filter_tanggal_sampai_mencakup_seluruh_hari_terakhir(): void
    {
        $admin = User::factory()->admin()->create();
        $dalam = \App\Models\Pesanan::factory()->denganDetail()->create(['created_at' => '2026-11-25 23:59:59']);
        $luar = \App\Models\Pesanan::factory()->denganDetail()->create(['created_at' => '2026-11-26 00:00:00']);

        $this->actingAs($admin)->get('/admin/pesanan?status=semua&sampai=2026-11-25')
            ->assertSee($dalam->kode)->assertDontSee($luar->kode);
    }
}
