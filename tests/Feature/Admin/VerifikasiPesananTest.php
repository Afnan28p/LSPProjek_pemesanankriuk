<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\UbahStatusPesanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VerifikasiPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $budi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin Kriyuk']);
        $this->budi = User::factory()->create(['name' => 'Budi Santoso', 'no_hp' => '081234567801', 'email' => 'budi@contoh.com']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function pesanan(StatusPesanan $status = StatusPesanan::MenungguVerifikasi, array $atribut = [], ?User $pemilik = null): Pesanan
    {
        return Pesanan::factory()->for($pemilik ?? $this->budi, 'user')->status($status)->denganDetail()->create($atribut);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_tamu_dan_pelanggan_tidak_bisa_mengakses_halaman_maupun_aksi(): void
    {
        $p = $this->pesanan();
        $semua = [
            ['get', '/admin/pesanan'],
            ['get', "/admin/pesanan/{$p->kode}"],
            ['post', "/admin/pesanan/{$p->kode}/terima"],
            ['post', "/admin/pesanan/{$p->kode}/tolak"],
            ['post', "/admin/pesanan/{$p->kode}/selesai"],
        ];

        foreach ($semua as [$metode, $url]) {
            $this->{$metode}($url)->assertRedirect(route('login'));
        }

        foreach ($semua as [$metode, $url]) {
            $this->actingAs($this->budi)->{$metode}($url, ['alasan' => 'Stok habis hari ini'])->assertForbidden();
        }

        $this->assertSame(StatusPesanan::MenungguVerifikasi, $p->fresh()->status);
    }

    // ---- daftar --------------------------------------------------------------------------------

    public function test_tab_bawaan_adalah_menunggu_verifikasi_dengan_jumlah_per_tab(): void
    {
        $baru = $this->pesanan(StatusPesanan::MenungguVerifikasi);
        $this->pesanan(StatusPesanan::MenungguVerifikasi);
        $bayar = $this->pesanan(StatusPesanan::MenungguPembayaran);
        $this->pesanan(StatusPesanan::MenungguKonfirmasiPembayaran);
        $this->pesanan(StatusPesanan::Diproses);
        $this->pesanan(StatusPesanan::Selesai);
        $this->pesanan(StatusPesanan::Ditolak);
        $this->pesanan(StatusPesanan::Dibatalkan);

        $this->sebagaiAdmin()->get('/admin/pesanan')
            ->assertOk()
            ->assertSee($baru->kode)
            ->assertDontSee($bayar->kode)
            ->assertSeeInOrder([
                'Menunggu verifikasi', '2', 'Menunggu pembayaran', '1', 'Konfirmasi pembayaran', '1',
                'Diproses', '1', 'Selesai', '1', 'Ditolak/Dibatalkan', '2', 'Semua', '8',
            ]);
    }

    public function test_setiap_tab_menampilkan_statusnya_saja(): void
    {
        $p = [
            'menunggu_pembayaran' => $this->pesanan(StatusPesanan::MenungguPembayaran),
            'menunggu_konfirmasi_pembayaran' => $this->pesanan(StatusPesanan::MenungguKonfirmasiPembayaran),
            'diproses' => $this->pesanan(StatusPesanan::Diproses),
            'selesai' => $this->pesanan(StatusPesanan::Selesai),
        ];
        $ditolak = $this->pesanan(StatusPesanan::Ditolak);
        $batal = $this->pesanan(StatusPesanan::Dibatalkan);

        foreach ($p as $tab => $pesanan) {
            $respons = $this->sebagaiAdmin()->get('/admin/pesanan?status='.$tab)->assertOk()->assertSee($pesanan->kode);
            foreach ($p as $lain) {
                if ($lain->isNot($pesanan)) {
                    $respons->assertDontSee($lain->kode);
                }
            }
        }

        $this->get('/admin/pesanan?status=ditolak')->assertSee($ditolak->kode)->assertSee($batal->kode)->assertDontSee($p['selesai']->kode);

        $semua = $this->get('/admin/pesanan?status=semua');
        foreach ([...$p, $ditolak, $batal] as $pesanan) {
            $semua->assertSee($pesanan->kode);
        }
    }

    public function test_tab_tidak_dikenal_menjadi_tab_bawaan(): void
    {
        $baru = $this->pesanan();

        $this->sebagaiAdmin()->get('/admin/pesanan?status=sembarang')->assertOk()->assertSee($baru->kode);
    }

    public function test_antrean_verifikasi_dari_yang_paling_lama(): void
    {
        $this->pesanan(StatusPesanan::MenungguVerifikasi, ['created_at' => now()->subHour()], User::factory()->create(['name' => 'Penelepon Baru']));
        $this->pesanan(StatusPesanan::MenungguVerifikasi, ['created_at' => now()->subDays(2)], User::factory()->create(['name' => 'Penelepon Lama']));

        $this->sebagaiAdmin()->get('/admin/pesanan')->assertSeeInOrder(['Penelepon Lama', 'Penelepon Baru']);
    }

    public function test_cari_berdasarkan_kode_dan_nama_pelanggan(): void
    {
        $sari = User::factory()->create(['name' => 'Sari Wulandari']);
        $milikBudi = $this->pesanan();
        $milikSari = $this->pesanan(StatusPesanan::MenungguVerifikasi, [], $sari);

        $this->sebagaiAdmin()->get('/admin/pesanan?q=Sari')->assertSee($milikSari->kode)->assertDontSee($milikBudi->kode);
        $this->get('/admin/pesanan?q=sari wul')->assertSee($milikSari->kode);
        $this->get('/admin/pesanan?q='.$milikBudi->kode)->assertSee($milikBudi->kode)->assertDontSee($milikSari->kode);
        $this->get('/admin/pesanan?q=tidak-ada-orang')->assertSee('Tidak ada pesanan yang cocok');
        // % dari pengunjung dianggap huruf biasa, bukan karakter pencarian.
        $this->get('/admin/pesanan?q=%25')->assertSee('Tidak ada pesanan yang cocok');
    }

    public function test_filter_tanggal_dibuat(): void
    {
        $lama = $this->pesanan(StatusPesanan::MenungguVerifikasi, ['created_at' => '2026-11-10 10:00:00']);
        $tengah = $this->pesanan(StatusPesanan::MenungguVerifikasi, ['created_at' => '2026-11-15 23:59:59']);
        $baru = $this->pesanan(StatusPesanan::MenungguVerifikasi, ['created_at' => '2026-11-20 00:00:00']);

        $this->sebagaiAdmin()->get('/admin/pesanan?dari=2026-11-12&sampai=2026-11-18')
            ->assertSee($tengah->kode)->assertDontSee($lama->kode)->assertDontSee($baru->kode);

        $this->get('/admin/pesanan?dari=2026-11-15&sampai=2026-11-15')->assertSee($tengah->kode)->assertDontSee($lama->kode);
        $this->get('/admin/pesanan?dari=2026-11-16')->assertSee($baru->kode)->assertDontSee($tengah->kode);
        $this->get('/admin/pesanan?sampai=2026-11-11')->assertSee($lama->kode)->assertDontSee($tengah->kode);
    }

    public function test_tanggal_tidak_valid_diabaikan(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->get('/admin/pesanan?dari=bukan-tanggal&sampai=2026-13-45')->assertOk()->assertSee($p->kode);
        $this->get('/admin/pesanan?dari=2026-02-31&sampai[]=x')->assertOk()->assertSee($p->kode);
    }

    public function test_pagination_dan_pindah_ke_halaman_terakhir_bila_halaman_kosong(): void
    {
        Pesanan::factory()->count(12)->for($this->budi, 'user')->denganDetail()->create();

        $this->sebagaiAdmin()->get('/admin/pesanan')->assertSee('page=2', false);
        $this->get('/admin/pesanan?page=2')->assertOk();
        $this->get('/admin/pesanan?page=9')->assertRedirect(route('admin.pesanan.index', ['page' => 2]));
    }

    public function test_daftar_tanpa_lazy_loading_dan_jumlah_query_tetap(): void
    {
        $this->pesanan();

        DB::enableQueryLog();
        $this->sebagaiAdmin()->get('/admin/pesanan')->assertOk();
        $awal = count(DB::getQueryLog());

        for ($i = 0; $i < 6; $i++) {
            $this->pesanan(StatusPesanan::MenungguVerifikasi, [], User::factory()->create());
        }
        DB::flushQueryLog();
        $this->get('/admin/pesanan')->assertOk();

        $this->assertSame($awal, count(DB::getQueryLog()));
    }

    // ---- detail --------------------------------------------------------------------------------

    public function test_detail_menampilkan_pelanggan_item_total_tipe_catatan_dan_timeline(): void
    {
        $menu = Menu::factory()->for(Kategori::factory())->create(['nama' => 'Ayam Kriyuk', 'harga' => 28000]);
        $p = Pesanan::factory()->for($this->budi, 'user')->denganDetail([[$menu, 2]])->create(['catatan' => 'Tanpa sambal', 'tipe_layanan' => 'take_away']);

        $this->sebagaiAdmin()->get(route('admin.pesanan.show', $p))
            ->assertOk()
            ->assertSee($p->kode)
            ->assertSee('Budi Santoso')->assertSee('081234567801')->assertSee('budi@contoh.com')
            ->assertSee('Ayam Kriyuk')->assertSee('Rp 28.000')->assertSee('Rp 56.000')
            ->assertSee('Bawa pulang')->assertSee('Tanpa sambal')
            ->assertSee('Perkembangan pesanan')->assertSee('Pesanan dikirim')
            ->assertSee('Terima pesanan')->assertSee('Tolak pesanan')
            ->assertDontSee('Tandai selesai');
    }

    public function test_tombol_aksi_di_detail_sesuai_status(): void
    {
        $diproses = $this->pesanan(StatusPesanan::Diproses);
        $this->sebagaiAdmin()->get(route('admin.pesanan.show', $diproses))->assertSee('Tandai selesai')->assertDontSee('Terima pesanan')->assertDontSee('Tolak pesanan');

        foreach ([StatusPesanan::MenungguPembayaran, StatusPesanan::MenungguKonfirmasiPembayaran, StatusPesanan::Selesai, StatusPesanan::Ditolak, StatusPesanan::Dibatalkan] as $status) {
            $this->get(route('admin.pesanan.show', $this->pesanan($status)))
                ->assertOk()->assertDontSee('Terima pesanan')->assertDontSee('Tolak pesanan')->assertDontSee('Tandai selesai');
        }
    }

    public function test_detail_menampilkan_alasan_penolakan_dan_pembayaran_terbaru(): void
    {
        $ditolak = $this->pesanan(StatusPesanan::Ditolak, ['alasan_penolakan' => 'Stok ayam habis']);
        $this->sebagaiAdmin()->get(route('admin.pesanan.show', $ditolak))->assertSee('Pesanan ditolak')->assertSee('Stok ayam habis');

        $konfirmasi = $this->pesanan(StatusPesanan::MenungguKonfirmasiPembayaran);
        $bayar = Pembayaran::factory()->for($konfirmasi, 'pesanan')->create(['nama_pengirim' => 'Budi S', 'jumlah' => $konfirmasi->total]);
        $this->get(route('admin.pesanan.show', $konfirmasi))->assertSee('Budi S')->assertSee(route('pembayaran.bukti', $bayar), false);
    }

    public function test_detail_kode_tidak_ada_menghasilkan_404(): void
    {
        $this->sebagaiAdmin()->get('/admin/pesanan/KRK-000000-9999')->assertNotFound();
    }

    // ---- terima --------------------------------------------------------------------------------

    public function test_terima_mengubah_status_dan_mencatat_verifikator(): void
    {
        Carbon::setTestNow('2026-11-25 14:30:00');
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.terima', $p))
            ->assertSessionHas('success', "Pesanan {$p->kode} diterima. Pelanggan bisa melanjutkan ke pembayaran.");

        $p->refresh();
        $this->assertSame(StatusPesanan::MenungguPembayaran, $p->status);
        $this->assertSame($this->admin->id, $p->diverifikasi_oleh);
        $this->assertTrue($p->diverifikasi_pada->equalTo('2026-11-25 14:30:00'));
        $this->assertNull($p->alasan_penolakan);
    }

    public function test_terima_kembali_ke_daftar_dengan_filter_yang_sama(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.terima', $p), ['status' => 'menunggu_verifikasi', 'q' => 'Budi', 'dari' => '2026-11-01', 'sampai' => '', 'page' => 2])
            ->assertRedirect(route('admin.pesanan.index', ['status' => 'menunggu_verifikasi', 'q' => 'Budi', 'dari' => '2026-11-01', 'page' => 2]));
    }

    public function test_terima_dari_detail_kembali_ke_detail(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.terima', ['pesanan' => $p, 'ke' => 'detail']))
            ->assertRedirect(route('admin.pesanan.show', $p));
    }

    public function test_pelanggan_melihat_perubahan_lewat_endpoint_status_polling(): void
    {
        $p = $this->pesanan();

        $this->actingAs($this->budi)->getJson(route('pesanan.status', $p))->assertJsonPath('status', 'menunggu_verifikasi');

        $this->actingAs($this->admin)->post(route('admin.pesanan.terima', $p));
        $this->app->forgetScopedInstances();

        $this->actingAs($this->budi)->getJson(route('pesanan.status', $p))
            ->assertJsonPath('status', 'menunggu_pembayaran')
            ->assertJsonPath('label', 'Menunggu pembayaran');
    }

    public function test_badge_sidebar_pesanan_berkurang_setelah_diterima(): void
    {
        $p = $this->pesanan();
        $this->pesanan();

        $this->sebagaiAdmin()->get('/admin')->assertSee('$store.menunggu.pesanan">2</span>', false);

        $this->post(route('admin.pesanan.terima', $p));

        $this->get('/admin')->assertSee('$store.menunggu.pesanan">1</span>', false);
    }

    // ---- tolak ---------------------------------------------------------------------------------

    public function test_tolak_mengubah_status_dan_menyimpan_alasan(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.tolak', $p), ['alasan' => 'Rice Bowl sedang habis.'])
            ->assertSessionHas('success', "Pesanan {$p->kode} ditolak.");

        $p->refresh();
        $this->assertSame(StatusPesanan::Ditolak, $p->status);
        $this->assertSame('Rice Bowl sedang habis.', $p->alasan_penolakan);
        $this->assertSame($this->admin->id, $p->diverifikasi_oleh);
        $this->assertNotNull($p->diverifikasi_pada);

        // Pelanggan membaca alasannya di halaman pesanannya.
        $this->actingAs($this->budi)->get(route('pesanan.show', $p))->assertSee('Rice Bowl sedang habis.');
    }

    public function test_tolak_tanpa_alasan_atau_alasan_pendek_ditolak_dan_modal_dibuka_ulang(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.tolak', $p), ['alasan' => '', 'status' => 'menunggu_verifikasi', 'q' => 'Budi'])
            ->assertRedirect(route('admin.pesanan.index', ['status' => 'menunggu_verifikasi', 'q' => 'Budi']))
            ->assertSessionHasErrors(['alasan' => 'Alasan penolakan wajib diisi.'])
            ->assertSessionHas('tolak_gagal', $p->id);

        $this->post(route('admin.pesanan.tolak', $p), ['alasan' => 'abc'])->assertSessionHasErrors(['alasan' => 'Alasan penolakan minimal 5 karakter.']);
        $this->post(route('admin.pesanan.tolak', $p), ['alasan' => str_repeat('a', 501)])->assertSessionHasErrors('alasan');

        $this->assertSame(StatusPesanan::MenungguVerifikasi, $p->fresh()->status);
        $this->assertNull($p->fresh()->alasan_penolakan);
    }

    public function test_tolak_gagal_dari_detail_kembali_ke_detail(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.tolak', $p), ['alasan' => '', 'ke' => 'detail'])
            ->assertRedirect(route('admin.pesanan.show', $p))
            ->assertSessionHasErrors('alasan');
    }

    public function test_alasan_di_escape_saat_ditampilkan(): void
    {
        $p = $this->pesanan();

        $this->sebagaiAdmin()->post(route('admin.pesanan.tolak', $p), ['alasan' => '<script>alert(1)</script> habis']);

        $this->get(route('admin.pesanan.show', $p))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    // ---- tandai selesai ------------------------------------------------------------------------

    public function test_tandai_selesai_dari_diproses(): void
    {
        $p = $this->pesanan(StatusPesanan::Diproses);

        $this->sebagaiAdmin()->post(route('admin.pesanan.selesai', $p))
            ->assertSessionHas('success', "Pesanan {$p->kode} ditandai selesai.");

        $this->assertSame(StatusPesanan::Selesai, $p->fresh()->status);
    }

    // ---- transisi tidak sah --------------------------------------------------------------------

    public static function statusSelainMenungguVerifikasi(): array
    {
        return [
            'menunggu pembayaran' => [StatusPesanan::MenungguPembayaran],
            // Sengaja disertakan: bisaBerubahKe() mengizinkan MenungguKonfirmasi -> MenungguPembayaran (pembayaran ditolak),
            // tetapi itu BUKAN "terima pesanan". Aksi terima hanya sah dari menunggu_verifikasi.
            'menunggu konfirmasi pembayaran' => [StatusPesanan::MenungguKonfirmasiPembayaran],
            'diproses' => [StatusPesanan::Diproses],
            'selesai' => [StatusPesanan::Selesai],
            'ditolak' => [StatusPesanan::Ditolak],
            'dibatalkan' => [StatusPesanan::Dibatalkan],
        ];
    }

    #[DataProvider('statusSelainMenungguVerifikasi')]
    public function test_terima_dan_tolak_ditolak_bila_status_bukan_menunggu_verifikasi(StatusPesanan $status): void
    {
        $p = $this->pesanan($status);

        $this->sebagaiAdmin()->post(route('admin.pesanan.terima', $p))->assertSessionHas('error', 'Pesanan ini sudah diproses admin lain.');
        $this->post(route('admin.pesanan.tolak', $p), ['alasan' => 'Alasan yang cukup panjang'])->assertSessionHas('error', 'Pesanan ini sudah diproses admin lain.');

        $p->refresh();
        $this->assertSame($status, $p->status);
        $this->assertNotSame('Alasan yang cukup panjang', $p->alasan_penolakan);
    }

    public static function statusSelainDiproses(): array
    {
        return [
            'menunggu verifikasi' => [StatusPesanan::MenungguVerifikasi],
            'menunggu pembayaran' => [StatusPesanan::MenungguPembayaran],
            'menunggu konfirmasi pembayaran' => [StatusPesanan::MenungguKonfirmasiPembayaran],
            'selesai' => [StatusPesanan::Selesai],
            'ditolak' => [StatusPesanan::Ditolak],
            'dibatalkan' => [StatusPesanan::Dibatalkan],
        ];
    }

    #[DataProvider('statusSelainDiproses')]
    public function test_tandai_selesai_ditolak_bila_status_bukan_diproses(StatusPesanan $status): void
    {
        $p = $this->pesanan($status);

        $this->sebagaiAdmin()->post(route('admin.pesanan.selesai', $p))->assertSessionHas('error');

        $this->assertSame($status, $p->fresh()->status);
    }

    // ---- verifikasi ganda dan konkurensi -------------------------------------------------------

    public function test_menerima_dua_kali_hanya_berhasil_sekali(): void
    {
        $p = $this->pesanan();
        $adminLain = User::factory()->admin()->create();

        $this->actingAs($this->admin)->post(route('admin.pesanan.terima', $p))->assertSessionHas('success');
        $verifikatorPertama = $p->fresh()->diverifikasi_oleh;

        $this->actingAs($adminLain)->post(route('admin.pesanan.terima', $p))
            ->assertSessionHas('error', 'Pesanan ini sudah diproses admin lain.')
            ->assertSessionMissing('success');

        // Verifikator tidak ditimpa oleh admin kedua.
        $this->assertSame($verifikatorPertama, $p->fresh()->diverifikasi_oleh);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $p->fresh()->status);
    }

    public function test_pesanan_yang_sudah_ditolak_tidak_bisa_diterima_admin_lain(): void
    {
        $p = $this->pesanan();

        $this->actingAs($this->admin)->post(route('admin.pesanan.tolak', $p), ['alasan' => 'Stok habis total']);
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.pesanan.terima', $p))->assertSessionHas('error');

        $p->refresh();
        $this->assertSame(StatusPesanan::Ditolak, $p->status);
        $this->assertSame('Stok habis total', $p->alasan_penolakan);
    }

    public function test_pesanan_yang_sudah_diterima_tidak_bisa_ditolak_belakangan(): void
    {
        $p = $this->pesanan();

        $this->actingAs($this->admin)->post(route('admin.pesanan.terima', $p));
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.pesanan.tolak', $p), ['alasan' => 'Terlambat menolak'])
            ->assertSessionHas('error', 'Pesanan ini sudah diproses admin lain.');

        $this->assertSame(StatusPesanan::MenungguPembayaran, $p->fresh()->status);
        $this->assertNull($p->fresh()->alasan_penolakan);
    }

    public function test_pelanggan_membatalkan_saat_admin_menekan_terima_pembatalan_menang(): void
    {
        $p = $this->pesanan();

        // Pelanggan membatalkan, sementara halaman admin masih menampilkan tombol Terima.
        $this->actingAs($this->budi)->post(route('pesanan.batal', $p));
        $this->actingAs($this->admin)->post(route('admin.pesanan.terima', $p))->assertSessionHas('error');

        $this->assertSame(StatusPesanan::Dibatalkan, $p->fresh()->status);
    }

    public function test_objek_usang_di_memori_tidak_menimpa_perubahan_admin_lain(): void
    {
        $p = $this->pesanan();

        // Admin A membaca pesanan (status masih menunggu_verifikasi), lalu admin B menolaknya.
        $usang = Pesanan::query()->findOrFail($p->id);
        $this->assertTrue((new UbahStatusPesanan)->tolak(Pesanan::query()->findOrFail($p->id), $this->admin, 'Ditolak lebih dulu'));

        // Admin A baru bertindak memakai objek lamanya: harus gagal, dan objeknya disegarkan.
        $this->assertSame(StatusPesanan::MenungguVerifikasi, $usang->status);
        $this->assertFalse((new UbahStatusPesanan)->terima($usang, User::factory()->admin()->create()));
        $this->assertSame(StatusPesanan::Ditolak, $usang->status);

        $this->assertSame(StatusPesanan::Ditolak, $p->fresh()->status);
        $this->assertSame('Ditolak lebih dulu', $p->fresh()->alasan_penolakan);
    }

    public function test_perubahan_status_dilakukan_dalam_transaksi_dengan_pembacaan_ulang(): void
    {
        $p = $this->pesanan();

        DB::enableQueryLog();
        (new UbahStatusPesanan)->terima($p, $this->admin);
        $log = collect(DB::getQueryLog())->pluck('query')->map(fn ($q) => strtolower($q))->all();

        // Urutan: baca ulang baris pesanan (select ... where id), lalu update status. Di MySQL select tersebut memakai
        // "for update" (SQLite, yang dipakai test, mengabaikan klausa itu).
        $this->assertStringContainsString('select', $log[0]);
        $this->assertStringContainsString('"pesanan"', $log[0]);
        $this->assertStringContainsString('update', collect($log)->first(fn ($q) => str_starts_with($q, 'update')));
        $this->assertSame(1, collect($log)->filter(fn ($q) => str_starts_with($q, 'update "pesanan"'))->count());
    }
}
