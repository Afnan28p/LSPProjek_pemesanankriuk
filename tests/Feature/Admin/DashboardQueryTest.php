<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusAkun;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Queries\DashboardQuery;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Data uji yang angkanya diketahui pasti (dihitung tangan di komentar), lalu dicocokkan dengan hasil SQL mentah.
 * "Sekarang" ditetapkan 25 November 2026 12.00, jadi jendela 7 hari adalah 19 sampai 25 November 2026.
 */
class DashboardQueryTest extends TestCase
{
    use RefreshDatabase;

    private DashboardQuery $query;

    private Menu $ayam;

    private Menu $esTeh;

    private Menu $burger;

    private Menu $donat;

    protected function setUp(): void
    {
        parent::setUp();

        $this->query = new DashboardQuery(CarbonImmutable::parse('2026-11-25 12:00:00'));
    }

    private function siapkanMenu(): void
    {
        $ayamGoreng = Kategori::factory()->create(['nama' => 'Ayam goreng']);
        $minuman = Kategori::factory()->create(['nama' => 'Minuman']);
        $burger = Kategori::factory()->create(['nama' => 'Burger']);

        $this->ayam = Menu::factory()->for($ayamGoreng)->create(['nama' => 'Ayam Kriyuk', 'harga' => 28000]);
        $this->esTeh = Menu::factory()->for($minuman)->create(['nama' => 'Es Teh Manis', 'harga' => 10000]);
        $this->burger = Menu::factory()->for($burger)->create(['nama' => 'Burger Pedas', 'harga' => 30000]);
        $this->donat = Menu::factory()->for($burger)->create(['nama' => 'Donat Kentang', 'harga' => 8000]);
    }

    private function pesan(string $waktu, StatusPesanan $status, array $item): Pesanan
    {
        return Pesanan::factory()->status($status)->denganDetail($item)->create(['created_at' => $waktu, 'updated_at' => $waktu]);
    }

    /** Dataset lengkap; lihat komentar tiap pesanan untuk angka yang diharapkan. */
    private function isiData(): void
    {
        $this->siapkanMenu();

        // Hari ini (25 Nov): 4 pesanan dibuat; yang diproses/selesai: 66.000 + 28.000 = 94.000.
        $this->pesan('2026-11-25 09:00:00', StatusPesanan::Diproses, [[$this->ayam, 2], [$this->esTeh, 1]]); // 56.000 + 10.000
        $this->pesan('2026-11-25 10:00:00', StatusPesanan::Selesai, [[$this->ayam, 1]]);                     // 28.000
        $this->pesan('2026-11-25 11:00:00', StatusPesanan::MenungguVerifikasi, [[$this->esTeh, 3]]);          // 30.000, tidak masuk pendapatan
        $this->pesan('2026-11-25 11:30:00', StatusPesanan::Ditolak, [[$this->burger, 5]]);                   // 150.000, ditolak: bukan penjualan
        // Batas hari: 23.59.59 masih hari ini, 00.00.00 besok bukan.
        $this->pesan('2026-11-25 23:59:59', StatusPesanan::MenungguPembayaran, [[$this->donat, 1]]);          // hari ini (pesanan ke-5), 8.000 bukan pendapatan
        $this->pesan('2026-11-26 00:00:00', StatusPesanan::Selesai, [[$this->ayam, 99]]);                    // besok: tidak dihitung di mana pun

        // Kemarin (24 Nov): selesai 60.000 (burger 2) dan donat 2.
        $this->pesan('2026-11-24 20:00:00', StatusPesanan::Selesai, [[$this->burger, 2], [$this->donat, 2]]); // 60.000 + 16.000 = 76.000

        // 22 Nov: dibatalkan, tidak dihitung.
        $this->pesan('2026-11-22 13:00:00', StatusPesanan::Dibatalkan, [[$this->ayam, 10]]);

        // 19 Nov 00.00.00: hari paling awal di jendela 7 hari, masih dihitung: es teh 4 = 40.000.
        $this->pesan('2026-11-19 00:00:00', StatusPesanan::Diproses, [[$this->esTeh, 4]]);

        // 18 Nov 23.59.59: sehari di luar jendela, tidak dihitung walau selesai.
        $this->pesan('2026-11-18 23:59:59', StatusPesanan::Selesai, [[$this->ayam, 50]]);

        // Akun: 2 pelanggan menunggu dihitung; pelanggan diterima, pelanggan ditolak, dan admin tidak.
        User::factory()->menunggu()->count(2)->create();
        User::factory()->create();
        User::factory()->ditolak()->create();
        User::factory()->admin()->create(['status_akun' => StatusAkun::Menunggu]);

        // Pembayaran: 2 menunggu dihitung; diterima dan ditolak tidak.
        $dasar = Pesanan::factory()->create(['created_at' => '2026-10-01 08:00:00']); // jauh sebelum jendela uji
        Pembayaran::factory()->for($dasar, 'pesanan')->count(2)->create(['status' => StatusPembayaran::Menunggu]);
        Pembayaran::factory()->for($dasar, 'pesanan')->create(['status' => StatusPembayaran::Diterima]);
        Pembayaran::factory()->for($dasar, 'pesanan')->create(['status' => StatusPembayaran::Ditolak]);
    }

    // ---- ringkasan -----------------------------------------------------------------------------

    public function test_ringkasan_mengembalikan_angka_yang_benar(): void
    {
        $this->isiData();

        $r = $this->query->ringkasan();

        $this->assertSame(5, $r['pesanan_hari_ini']);       // 09.00, 10.00, 11.00, 11.30, 23.59.59
        $this->assertSame(94000, $r['pendapatan_hari_ini']); // 66.000 + 28.000
        $this->assertSame(2, $r['akun_menunggu']);
        // menunggu_verifikasi: pesanan 11.00 hari ini; pesanan-pesanan lain (termasuk $dasar dari pembayaran) berstatus bawaan factory yang sama.
        $this->assertSame(
            Pesanan::query()->where('status', 'menunggu_verifikasi')->count(),
            $r['pesanan_menunggu'],
        );
        $this->assertSame(2, $r['pembayaran_menunggu']);
    }

    public function test_pesanan_menunggu_verifikasi_dihitung_per_status(): void
    {
        $this->siapkanMenu();
        $this->pesan('2026-11-25 09:00:00', StatusPesanan::MenungguVerifikasi, [[$this->ayam, 1]]);
        $this->pesan('2026-11-10 09:00:00', StatusPesanan::MenungguVerifikasi, [[$this->ayam, 1]]); // lama pun tetap menunggu
        $this->pesan('2026-11-25 09:00:00', StatusPesanan::MenungguPembayaran, [[$this->ayam, 1]]);
        $this->pesan('2026-11-25 09:00:00', StatusPesanan::Diproses, [[$this->ayam, 1]]);

        $this->assertSame(2, $this->query->ringkasan()['pesanan_menunggu']);
        $this->assertSame(2, $this->query->menunggu()['pesanan']);
    }

    public function test_ringkasan_pada_database_kosong_semuanya_nol(): void
    {
        $this->assertSame([
            'pesanan_hari_ini' => 0,
            'pendapatan_hari_ini' => 0,
            'akun_menunggu' => 0,
            'pesanan_menunggu' => 0,
            'pembayaran_menunggu' => 0,
        ], $this->query->ringkasan());
    }

    public function test_pendapatan_hari_ini_tidak_ikut_hari_lain(): void
    {
        $this->siapkanMenu();
        $this->pesan('2026-11-24 23:59:59', StatusPesanan::Selesai, [[$this->ayam, 1]]);
        $this->pesan('2026-11-26 00:00:00', StatusPesanan::Selesai, [[$this->ayam, 1]]);

        $this->assertSame(0, $this->query->ringkasan()['pendapatan_hari_ini']);

        $this->pesan('2026-11-25 00:00:00', StatusPesanan::Selesai, [[$this->ayam, 2]]);

        $this->assertSame(56000, $this->query->ringkasan()['pendapatan_hari_ini']);
    }

    // ---- menunggu ------------------------------------------------------------------------------

    public function test_menunggu_menghitung_akun_pesanan_dan_pembayaran(): void
    {
        $this->isiData();

        $m = $this->query->menunggu();

        $this->assertSame(2, $m['akun']);
        $this->assertSame(2, $m['pembayaran']);
        $this->assertSame(Pesanan::query()->where('status', 'menunggu_verifikasi')->count(), $m['pesanan']);
        $this->assertSame(['akun', 'pesanan', 'pembayaran'], array_keys($m));
    }

    // ---- menu terlaris -------------------------------------------------------------------------

    public function test_menu_terlaris_urut_menurun_dan_mengabaikan_ditolak_dibatalkan_dan_di_luar_7_hari(): void
    {
        $this->isiData();

        $t = $this->query->menuTerlaris();

        // Es teh: 1 + 3 + 4 = 8 porsi (80.000). Ayam: 2 + 1 = 3 porsi (84.000). Burger: 2 porsi (60.000; yang 5 ditolak).
        // Donat: 1 + 2 = 3 porsi (24.000). Ayam dan donat sama-sama 3 porsi: urut nama (Ayam sebelum Donat).
        $this->assertSame(['Es Teh Manis', 'Ayam Kriyuk', 'Donat Kentang', 'Burger Pedas'], array_column($t, 'nama'));
        $this->assertSame([8, 3, 3, 2], array_column($t, 'terjual'));
        $this->assertSame([80000, 84000, 24000, 60000], array_column($t, 'omzet'));
        $this->assertSame(['Minuman', 'Ayam goreng', 'Burger', 'Burger'], array_column($t, 'kategori'));
        $this->assertSame($this->esTeh->id, $t[0]['menu_id']);
    }

    public function test_menu_terlaris_dibatasi_jumlahnya(): void
    {
        $this->isiData();

        $this->assertCount(2, $this->query->menuTerlaris(2));
        $this->assertSame(['Es Teh Manis', 'Ayam Kriyuk'], array_column($this->query->menuTerlaris(2), 'nama'));
        $this->assertCount(4, $this->query->menuTerlaris(5));
    }

    public function test_menu_terlaris_tetap_menampilkan_menu_yang_sudah_dihapus(): void
    {
        $this->isiData();
        $this->burger->delete();

        $baris = collect($this->query->menuTerlaris())->firstWhere('nama', 'Burger Pedas');

        // LEFT JOIN: nama dari snapshot detail pesanan, kategori tetap terbaca walau baris menu di-soft-delete.
        $this->assertNotNull($baris);
        $this->assertSame(2, $baris['terjual']);
        $this->assertSame('Burger', $baris['kategori']);
    }

    public function test_menu_terlaris_kosong_bila_tidak_ada_penjualan(): void
    {
        $this->assertSame([], $this->query->menuTerlaris());
    }

    // ---- pendapatan 7 hari ---------------------------------------------------------------------

    public function test_pendapatan_tujuh_hari_selalu_tujuh_entri_berurutan(): void
    {
        $this->isiData();

        $p = $this->query->pendapatanTujuhHari();

        $this->assertCount(7, $p);
        $this->assertSame(
            ['2026-11-19', '2026-11-20', '2026-11-21', '2026-11-22', '2026-11-23', '2026-11-24', '2026-11-25'],
            array_column($p, 'tanggal'),
        );
        // 19: es teh 4 = 40.000 (diproses). 24: burger 2 + donat 2 = 76.000. 25: 94.000. Hari lain 0 (dibatalkan dan di luar jendela diabaikan).
        $this->assertSame([40000, 0, 0, 0, 0, 76000, 94000], array_column($p, 'pendapatan'));
        $this->assertSame([false, false, false, false, false, false, true], array_column($p, 'hari_ini'));
    }

    public function test_pendapatan_tujuh_hari_pada_database_kosong_nol_semua(): void
    {
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], array_column($this->query->pendapatanTujuhHari(), 'pendapatan'));
    }

    public function test_beberapa_pesanan_di_hari_yang_sama_dijumlahkan(): void
    {
        $this->siapkanMenu();
        $this->pesan('2026-11-23 08:00:00', StatusPesanan::Selesai, [[$this->ayam, 1]]);
        $this->pesan('2026-11-23 21:30:00', StatusPesanan::Diproses, [[$this->esTeh, 2]]);

        $this->assertSame(48000, $this->query->pendapatanTujuhHari()[4]['pendapatan']);
    }

    // ---- keamanan SQL --------------------------------------------------------------------------

    public function test_semua_query_memakai_parameter_binding_tanpa_interpolasi_string(): void
    {
        $sumber = file_get_contents(app_path('Queries/DashboardQuery.php'));

        // Setiap SQL ditulis dalam tanda kutip tunggal (tidak mungkin menyisipkan variabel) dan nilai lewat "?".
        $this->assertSame(0, preg_match('/DB::(select|statement|raw|unprepared)\(\s*"/', $sumber), 'SQL tidak boleh memakai kutip ganda (interpolasi).');
        // Penyambungan string ke SQL berbentuk '...' . $variabel atau $variabel . '...'.
        $this->assertSame(0, preg_match('/\x27\s*\.\s*\$|\$\w+\s*\.\s*\x27/', $sumber), 'SQL tidak boleh disambung dengan variabel.');
        $this->assertStringNotContainsString('DB::raw', $sumber);
        $this->assertStringNotContainsString('whereRaw', $sumber);
        $this->assertGreaterThanOrEqual(4, substr_count($sumber, 'DB::select('));
    }

    public function test_query_berjalan_dengan_binding_dan_mencatat_parameter(): void
    {
        $this->isiData();

        DB::enableQueryLog();
        $this->query->ringkasan();
        $this->query->menuTerlaris();
        $log = DB::getQueryLog();

        $this->assertCount(2, $log);
        // Bagian "? " di SQL dan nilai di bindings, bukan tertanam di teks SQL.
        $this->assertStringContainsString('?', $log[0]['query']);
        $this->assertStringNotContainsString('2026-11-25', $log[0]['query']);
        $this->assertContains('2026-11-25 00:00:00', $log[0]['bindings']);
        $this->assertContains('2026-11-26 00:00:00', $log[0]['bindings']);
        $this->assertContains(5, $log[1]['bindings']);
    }
}
