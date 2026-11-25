<?php

namespace Tests\Feature;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PesananSayaTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = User::factory()->create(['name' => 'Pelanggan A']);
        $this->b = User::factory()->create(['name' => 'Pelanggan B']);
    }

    private function pesanan(User $user, StatusPesanan $status = StatusPesanan::MenungguVerifikasi, array $atribut = []): Pesanan
    {
        return Pesanan::factory()->for($user, 'user')->status($status)->denganDetail()->create($atribut);
    }

    // ---- daftar /pesanan -----------------------------------------------------------------------

    public function test_tamu_diarahkan_ke_masuk_dan_admin_ditolak(): void
    {
        $this->get('/pesanan')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())->get('/pesanan')->assertForbidden();
    }

    public function test_daftar_hanya_memuat_pesanan_milik_sendiri(): void
    {
        $milikA = $this->pesanan($this->a);
        $milikB = $this->pesanan($this->b);

        $this->actingAs($this->a)->get('/pesanan')
            ->assertOk()
            ->assertSee($milikA->kode)
            ->assertDontSee($milikB->kode);
    }

    public function test_tab_mengelompokkan_status(): void
    {
        $aktif = [
            $this->pesanan($this->a, StatusPesanan::MenungguVerifikasi),
            $this->pesanan($this->a, StatusPesanan::MenungguPembayaran),
            $this->pesanan($this->a, StatusPesanan::MenungguKonfirmasiPembayaran),
            $this->pesanan($this->a, StatusPesanan::Diproses),
        ];
        $selesai = $this->pesanan($this->a, StatusPesanan::Selesai);
        $ditolak = $this->pesanan($this->a, StatusPesanan::Ditolak);
        $batal = $this->pesanan($this->a, StatusPesanan::Dibatalkan);

        $halaman = $this->actingAs($this->a);

        $respons = $halaman->get('/pesanan')->assertOk();
        foreach ($aktif as $p) {
            $respons->assertSee($p->kode);
        }
        $respons->assertDontSee($selesai->kode)->assertDontSee($ditolak->kode)->assertDontSee($batal->kode);

        $halaman->get('/pesanan?tab=selesai')->assertSee($selesai->kode)->assertDontSee($aktif[0]->kode);

        $halaman->get('/pesanan?tab=ditolak')
            ->assertSee($ditolak->kode)->assertSee($batal->kode)
            ->assertDontSee($selesai->kode)->assertDontSee($aktif[0]->kode);
    }

    public function test_tab_tidak_dikenal_dianggap_tab_aktif(): void
    {
        $aktif = $this->pesanan($this->a);

        $this->actingAs($this->a)->get('/pesanan?tab=sembarang')->assertOk()->assertSee($aktif->kode);
    }

    public function test_baris_menampilkan_kode_tanggal_jumlah_item_total_dan_badge(): void
    {
        $menu = Menu::factory()->create(['harga' => 28000]);
        $pesanan = Pesanan::factory()->for($this->a, 'user')->denganDetail([[$menu, 2]])->create(['created_at' => '2026-11-25 10:30:00']);

        $this->actingAs($this->a)->get('/pesanan')
            ->assertSee($pesanan->kode)
            ->assertSee('25 November 2026, 10.30 WIB')
            ->assertSee('2 item')
            ->assertSee('Rp 56.000')
            ->assertSee('Menunggu verifikasi');
    }

    public function test_aksi_bayar_sekarang_hanya_untuk_menunggu_pembayaran(): void
    {
        $this->pesanan($this->a, StatusPesanan::MenungguVerifikasi);
        $this->actingAs($this->a)->get('/pesanan')->assertDontSee('Bayar sekarang');

        $bayar = $this->pesanan($this->a, StatusPesanan::MenungguPembayaran);
        $this->actingAs($this->a)->get('/pesanan')->assertSee('Bayar sekarang')->assertSee("/pesanan/{$bayar->kode}/bayar", false);
    }

    public function test_jumlah_per_tab_dan_empty_state(): void
    {
        $this->pesanan($this->a, StatusPesanan::Selesai);
        $this->pesanan($this->a, StatusPesanan::Selesai);

        $this->actingAs($this->a)->get('/pesanan')
            ->assertSee('Belum ada pesanan yang berjalan')
            ->assertSeeInOrder(['Aktif', '0', 'Selesai', '2', 'Ditolak/Dibatalkan', '0']);
    }

    public function test_daftar_dipaginasi_dan_jumlah_query_tetap(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->pesanan($this->a);
        }

        $this->actingAs($this->a)->get('/pesanan')->assertOk()->assertSee('page=2', false);

        DB::enableQueryLog();
        $this->get('/pesanan')->assertOk();
        $sedikit = count(DB::getQueryLog());

        for ($i = 0; $i < 5; $i++) {
            $this->pesanan($this->a);
        }
        DB::flushQueryLog();
        $this->get('/pesanan')->assertOk();

        $this->assertSame($sedikit, count(DB::getQueryLog()));
    }

    // ---- detail /pesanan/{kode} ----------------------------------------------------------------

    public function test_pelanggan_a_tidak_bisa_melihat_pesanan_pelanggan_b(): void
    {
        $milikB = $this->pesanan($this->b);

        $this->actingAs($this->a)->get(route('pesanan.show', $milikB))->assertForbidden();
        $this->actingAs($this->a)->getJson(route('pesanan.status', $milikB))->assertForbidden();
        $this->actingAs($this->a)->post(route('pesanan.batal', $milikB))->assertForbidden();

        $this->assertSame(StatusPesanan::MenungguVerifikasi, $milikB->fresh()->status);
    }

    public function test_detail_menampilkan_timeline_rincian_dan_tombol_batal(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguVerifikasi, ['catatan' => 'Tanpa sambal']);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee($pesanan->kode)
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Perkembangan pesanan')
            ->assertSee('Pesanan dikirim')
            ->assertSee('Tanpa sambal')
            ->assertSee('Batalkan pesanan')
            ->assertSee('Ya, batalkan pesanan')
            ->assertDontSee('Bayar sekarang');
    }

    public function test_detail_menunggu_pembayaran_menampilkan_bayar_sekarang_dan_batal(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguPembayaran);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertSee('Bayar sekarang')
            ->assertSee('Batalkan pesanan')
            ->assertSee('Belum ada bukti pembayaran');
    }

    public function test_pembayaran_ditolak_menampilkan_alasan_dan_unggah_ulang(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguPembayaran);
        Pembayaran::factory()->for($pesanan, 'pesanan')->create([
            'status' => StatusPembayaran::Ditolak,
            'catatan_admin' => 'Nominal tidak sesuai',
            'jumlah' => $pesanan->total,
        ]);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertSee('Unggah ulang bukti')
            ->assertDontSee('Bayar sekarang')
            ->assertSee('Nominal tidak sesuai')
            ->assertSee('Ditolak');
    }

    public function test_info_pembayaran_terbaru_dan_statusnya_tampil(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguKonfirmasiPembayaran);
        Pembayaran::factory()->for($pesanan, 'pesanan')->create([
            'status' => StatusPembayaran::Menunggu,
            'jumlah' => $pesanan->total,
            'nama_pengirim' => 'Pelanggan A',
        ]);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertSee('Status pembayaran')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Pelanggan A')
            ->assertDontSee('Batalkan pesanan')
            ->assertDontSee('Bayar sekarang');
    }

    public function test_pesanan_ditolak_menampilkan_alasan_penolakan(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::Ditolak, ['alasan_penolakan' => 'Stok ayam habis hari ini']);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertSee('Pesanan ditolak')
            ->assertSee('Stok ayam habis hari ini')
            ->assertDontSee('Batalkan pesanan');
    }

    #[DataProvider('statusFinal')]
    public function test_halaman_final_tidak_menyebut_pembaruan_otomatis(StatusPesanan $status): void
    {
        $pesanan = $this->pesanan($this->a, $status);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertDontSee('diperbarui otomatis')
            ->assertSee('final\u0022:true', false);
    }

    public static function statusFinal(): array
    {
        return ['selesai' => [StatusPesanan::Selesai], 'ditolak' => [StatusPesanan::Ditolak], 'dibatalkan' => [StatusPesanan::Dibatalkan]];
    }

    public function test_halaman_aktif_memuat_konfigurasi_polling(): void
    {
        $pesanan = $this->pesanan($this->a);

        $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))
            ->assertSee('diperbarui otomatis')
            ->assertSee('pantauPesanan', false)
            ->assertSee('final\u0022:false', false)
            ->assertSee('u0022url\u0022', false);
    }

    public function test_detail_tidak_melakukan_lazy_loading_pada_semua_status(): void
    {
        // preventLazyLoading aktif di lingkungan non-produksi: relasi yang lupa di-eager-load akan melempar exception.
        foreach (StatusPesanan::cases() as $status) {
            $pesanan = $this->pesanan($this->a, $status);

            $this->actingAs($this->a)->get(route('pesanan.show', $pesanan))->assertOk();
        }
    }

    // ---- timeline ------------------------------------------------------------------------------

    public static function langkahAktif(): array
    {
        return [
            'menunggu verifikasi' => [StatusPesanan::MenungguVerifikasi, 'Pesanan dikirim'],
            'menunggu pembayaran' => [StatusPesanan::MenungguPembayaran, 'Pesanan diterima admin'],
            'menunggu konfirmasi' => [StatusPesanan::MenungguKonfirmasiPembayaran, 'Konfirmasi pembayaran'],
            'diproses' => [StatusPesanan::Diproses, 'Pesanan diproses'],
            'ditolak' => [StatusPesanan::Ditolak, 'Pesanan ditolak'],
            'dibatalkan' => [StatusPesanan::Dibatalkan, 'Pesanan dibatalkan'],
        ];
    }

    #[DataProvider('langkahAktif')]
    public function test_langkah_timeline_yang_aktif_sesuai_status(StatusPesanan $status, string $judulAktif): void
    {
        $pesanan = $this->pesanan($this->a, $status)->load('pembayaranTerbaru');

        $langkah = \App\Support\LinimasaPesanan::untuk($pesanan);
        $aktif = array_values(array_filter($langkah, fn ($l) => $l['status'] === 'aktif'));

        $this->assertCount(1, $aktif);
        $this->assertSame($judulAktif, $aktif[0]['judul']);
    }

    public function test_pesanan_selesai_semua_langkah_selesai(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::Selesai)->load('pembayaranTerbaru');

        $semua = array_unique(array_column(\App\Support\LinimasaPesanan::untuk($pesanan), 'status'));

        $this->assertSame(['selesai'], $semua);
    }

    // ---- endpoint status (polling) -------------------------------------------------------------

    public function test_endpoint_status_mengembalikan_json_yang_benar(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguPembayaran);

        $this->actingAs($this->a)->getJson(route('pesanan.status', $pesanan))
            ->assertOk()
            ->assertJsonPath('status', 'menunggu_pembayaran')
            ->assertJsonPath('label', 'Menunggu pembayaran')
            ->assertJsonPath('final', false)
            ->assertJsonPath('pembayaran_label', null)
            ->assertJsonPath('versi', 'menunggu_pembayaran||')
            ->assertJsonStructure(['status', 'label', 'pembayaran_label', 'final', 'versi', 'html'])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_endpoint_status_final_ditandai_final(): void
    {
        foreach ([StatusPesanan::Selesai, StatusPesanan::Ditolak, StatusPesanan::Dibatalkan] as $status) {
            $pesanan = $this->pesanan($this->a, $status);

            $this->actingAs($this->a)->getJson(route('pesanan.status', $pesanan))->assertJsonPath('final', true);
        }
    }

    public function test_html_hanya_dikirim_bila_versi_berbeda(): void
    {
        $pesanan = $this->pesanan($this->a);
        $versi = $this->actingAs($this->a)->getJson(route('pesanan.status', $pesanan))->json('versi');

        $sama = $this->actingAs($this->a)->getJson(route('pesanan.status', $pesanan).'?versi='.urlencode($versi));
        $sama->assertOk()->assertJsonMissingPath('html');

        $pesanan->update(['status' => StatusPesanan::MenungguPembayaran]);
        $this->app->forgetScopedInstances();

        $beda = $this->actingAs($this->a)->getJson(route('pesanan.status', $pesanan).'?versi='.urlencode($versi));
        $beda->assertJsonPath('status', 'menunggu_pembayaran')
            ->assertJsonPath('label', 'Menunggu pembayaran');
        $this->assertStringContainsString('Bayar sekarang', $beda->json('html'));
    }

    public function test_versi_berubah_ketika_pembayaran_berubah(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguKonfirmasiPembayaran);
        $bayar = Pembayaran::factory()->for($pesanan, 'pesanan')->create(['status' => StatusPembayaran::Menunggu, 'jumlah' => $pesanan->total]);

        $awal = $this->actingAs($this->a)->getJson(route('pesanan.status', $pesanan))->assertJsonPath('pembayaran_label', 'Menunggu verifikasi')->json('versi');

        $bayar->update(['status' => StatusPembayaran::Ditolak]);

        $this->getJson(route('pesanan.status', $pesanan))
            ->assertJsonPath('pembayaran_label', 'Ditolak')
            ->assertJsonPath('versi', fn ($v) => $v !== $awal);
    }

    public function test_endpoint_status_butuh_login_dan_kode_harus_ada(): void
    {
        $pesanan = $this->pesanan($this->a);

        $this->getJson(route('pesanan.status', $pesanan))->assertUnauthorized();
        $this->actingAs($this->a)->getJson('/pesanan/KRK-000000-9999/status')->assertNotFound();
    }

    // ---- batal ---------------------------------------------------------------------------------

    public static function statusBolehBatal(): array
    {
        return [
            'menunggu verifikasi' => [StatusPesanan::MenungguVerifikasi],
            'menunggu pembayaran' => [StatusPesanan::MenungguPembayaran],
        ];
    }

    #[DataProvider('statusBolehBatal')]
    public function test_batal_berhasil_pada_status_yang_diizinkan(StatusPesanan $status): void
    {
        $pesanan = $this->pesanan($this->a, $status);

        $this->actingAs($this->a)->post(route('pesanan.batal', $pesanan))
            ->assertRedirect(route('pesanan.show', $pesanan))
            ->assertSessionHas('success', "Pesanan {$pesanan->kode} dibatalkan.");

        $this->assertSame(StatusPesanan::Dibatalkan, $pesanan->fresh()->status);
    }

    public static function statusTidakBolehBatal(): array
    {
        return [
            'menunggu konfirmasi pembayaran' => [StatusPesanan::MenungguKonfirmasiPembayaran],
            'diproses' => [StatusPesanan::Diproses],
            'selesai' => [StatusPesanan::Selesai],
            'ditolak' => [StatusPesanan::Ditolak],
            'dibatalkan' => [StatusPesanan::Dibatalkan],
        ];
    }

    #[DataProvider('statusTidakBolehBatal')]
    public function test_batal_ditolak_pada_status_yang_tidak_diizinkan(StatusPesanan $status): void
    {
        $pesanan = $this->pesanan($this->a, $status);

        $this->actingAs($this->a)->post(route('pesanan.batal', $pesanan))
            ->assertRedirect(route('pesanan.show', $pesanan))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $this->assertSame($status, $pesanan->fresh()->status);
    }

    public function test_batal_memakai_status_terkini_bukan_status_di_halaman_lama(): void
    {
        $pesanan = $this->pesanan($this->a, StatusPesanan::MenungguVerifikasi);

        // Halaman pelanggan masih menampilkan tombol Batalkan, tetapi admin sudah menerima pesanan dan pelanggan membayar.
        $pesanan->update(['status' => StatusPesanan::MenungguKonfirmasiPembayaran]);

        $this->actingAs($this->a)->post(route('pesanan.batal', $pesanan))->assertSessionHas('error');

        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $pesanan->fresh()->status);
    }

    public function test_tamu_tidak_bisa_membatalkan(): void
    {
        $pesanan = $this->pesanan($this->a);

        $this->post(route('pesanan.batal', $pesanan))->assertRedirect(route('login'));

        $this->assertSame(StatusPesanan::MenungguVerifikasi, $pesanan->fresh()->status);
    }

    public function test_pesanan_dibatalkan_pindah_ke_tab_ditolak_dibatalkan(): void
    {
        $pesanan = $this->pesanan($this->a);

        $this->actingAs($this->a)->post(route('pesanan.batal', $pesanan));

        $this->get('/pesanan'); // toast "dibatalkan" (flash) memuat kode pesanan; habiskan dulu
        $this->get('/pesanan')->assertDontSee($pesanan->kode);
        $this->get('/pesanan?tab=ditolak')->assertSee($pesanan->kode)->assertSee('Dibatalkan');
    }
}
