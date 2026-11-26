<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin Kriyuk']);
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_tamu_pelanggan_dan_akun_belum_diterima_tidak_bisa_membuka_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->getJson('/admin/menunggu')->assertUnauthorized();

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson('/admin/menunggu')->assertForbidden();
    }

    // ---- halaman -------------------------------------------------------------------------------

    public function test_dashboard_menampilkan_kartu_stat_dengan_tautan(): void
    {
        User::factory()->menunggu()->count(2)->create();
        $menu = Menu::factory()->for(Kategori::factory())->create(['nama' => 'Ayam Kriyuk', 'harga' => 20000]);
        Pesanan::factory()->status(StatusPesanan::Diproses)->denganDetail([[$menu, 3]])->create(['created_at' => now()]);
        Pesanan::factory()->status(StatusPesanan::MenungguVerifikasi)->denganDetail([[$menu, 1]])->create(['created_at' => now()]);
        Pembayaran::factory()->for(Pesanan::factory()->create(['created_at' => now()->subDays(20)]), 'pesanan')->create(['status' => StatusPembayaran::Menunggu]);

        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('Pesanan hari ini')
            ->assertSee('Pendapatan hari ini')
            ->assertSee('Rp 60.000')
            ->assertSee('Akun menunggu verifikasi')
            ->assertSee('Pesanan menunggu verifikasi')
            ->assertSee('Pembayaran menunggu verifikasi')
            ->assertSee(route('admin.akun.index'), false)
            ->assertSee('/admin/pesanan?status=menunggu_verifikasi', false)
            ->assertSee('/admin/pembayaran', false)
            ->assertSee('$store.menunggu.akun', false)
            ->assertSee('$store.menunggu.pesanan', false)
            ->assertSee('$store.menunggu.pembayaran', false);
    }

    public function test_dashboard_menampilkan_menu_terlaris_dan_grafik_tujuh_hari(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Ayam goreng']);
        $ayam = Menu::factory()->for($kategori)->create(['nama' => 'Ayam Kriyuk', 'harga' => 20000]);
        $teh = Menu::factory()->for($kategori)->create(['nama' => 'Es Teh Manis', 'harga' => 10000]);
        Pesanan::factory()->status(StatusPesanan::Selesai)->denganDetail([[$ayam, 4], [$teh, 1]])->create(['created_at' => now()->subDay()]);
        Pesanan::factory()->status(StatusPesanan::Diproses)->denganDetail([[$teh, 2]])->create(['created_at' => now()]);

        $respons = $this->actingAs($this->admin)->get('/admin')->assertOk();

        $respons->assertSee('5 menu terlaris, 7 hari terakhir')
            ->assertSeeInOrder(['Ayam Kriyuk', '4 porsi', 'Es Teh Manis', '3 porsi'])
            ->assertSee('Pendapatan 7 hari terakhir')
            ->assertSee('Hari ini')
            ->assertSee('Rp 110.000');

        // Tujuh batang, satu di antaranya warna brand (hari ini).
        $this->assertSame(7, substr_count($respons->getContent(), 'rounded-t-md'));
        $this->assertSame(1, substr_count($respons->getContent(), 'rounded-t-md bg-brand'));
    }

    public function test_dashboard_data_kosong_menampilkan_empty_state_dan_nol(): void
    {
        $this->actingAs($this->admin)->get('/admin')
            ->assertOk()
            ->assertSee('Belum ada penjualan')
            ->assertSee('Rp 0');
    }

    public function test_dashboard_tidak_lazy_loading_dan_jumlah_query_tetap(): void
    {
        $menu = Menu::factory()->for(Kategori::factory())->create();
        Pesanan::factory()->denganDetail([[$menu, 1]])->create();

        \Illuminate\Support\Facades\DB::enableQueryLog();
        $this->actingAs($this->admin)->get('/admin')->assertOk();
        $awal = count(\Illuminate\Support\Facades\DB::getQueryLog());

        Pesanan::factory()->count(5)->denganDetail([[$menu, 2]])->create();
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $this->get('/admin')->assertOk();

        $this->assertSame($awal, count(\Illuminate\Support\Facades\DB::getQueryLog()));
    }

    // ---- badge sidebar dan polling -------------------------------------------------------------

    public function test_badge_sidebar_menampilkan_akun_pesanan_dan_pembayaran_menunggu(): void
    {
        User::factory()->menunggu()->count(2)->create();
        Pesanan::factory()->status(StatusPesanan::MenungguVerifikasi)->count(3)->create();
        $lama = Pesanan::factory()->status(StatusPesanan::Diproses)->create();
        Pembayaran::factory()->for($lama, 'pesanan')->count(4)->create(['status' => StatusPembayaran::Menunggu]);

        $this->actingAs($this->admin)->get('/admin/akun')
            ->assertSee('$store.menunggu.akun">2</span><span class="sr-only"> menunggu</span>', false)
            ->assertSee('$store.menunggu.pesanan">3</span><span class="sr-only"> menunggu</span>', false)
            ->assertSee('$store.menunggu.pembayaran">4</span><span class="sr-only"> menunggu</span>', false)
            ->assertSee('pantauAdmin', false);
    }

    public function test_endpoint_menunggu_mengembalikan_json_yang_benar(): void
    {
        User::factory()->menunggu()->count(2)->create();
        Pesanan::factory()->status(StatusPesanan::MenungguVerifikasi)->count(3)->create();
        Pesanan::factory()->status(StatusPesanan::MenungguPembayaran)->count(5)->create();
        Pembayaran::factory()->for(Pesanan::factory()->create(), 'pesanan')->create(['status' => StatusPembayaran::Menunggu]);

        $this->actingAs($this->admin)->getJson('/admin/menunggu')
            ->assertOk()
            ->assertExactJson(['akun' => 2, 'pesanan' => 4, 'pembayaran' => 1, 'total' => 7])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_endpoint_menunggu_berubah_ketika_ada_pesanan_baru(): void
    {
        $this->actingAs($this->admin)->getJson('/admin/menunggu')->assertJsonPath('pesanan', 0);

        Pesanan::factory()->status(StatusPesanan::MenungguVerifikasi)->create();

        $this->getJson('/admin/menunggu')->assertJsonPath('pesanan', 1)->assertJsonPath('total', 1);
    }
}
