<?php

namespace Tests\Feature\Api;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pelanggan = User::factory()->create();
        Sanctum::actingAs($this->pelanggan);
    }

    public function test_buat_pesanan_menghitung_total_dari_harga_di_database(): void
    {
        $ayam = Menu::factory()->create(['harga' => 28000]);
        $teh = Menu::factory()->create(['harga' => 10000]);

        $res = $this->postJson('/api/pesanan', [
            'tipe_layanan' => 'take_away',
            'catatan' => 'Tanpa sambal',
            'total' => 1,
            'item' => [
                ['menu_id' => $ayam->id, 'jumlah' => 2, 'harga' => 1],
                ['menu_id' => $teh->id, 'jumlah' => 1],
                // Menu yang sama dua kali dijumlahkan, seperti keranjang web.
                ['menu_id' => $teh->id, 'jumlah' => 1],
            ],
        ])->assertCreated();

        $res->assertJsonPath('data.total', 76000)
            ->assertJsonPath('data.status.nilai', 'menunggu_verifikasi')
            ->assertJsonPath('data.tipe_layanan.nilai', 'take_away')
            ->assertJsonCount(2, 'data.detail');

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame($this->pelanggan->id, $pesanan->user_id);
        $this->assertSame(76000, $pesanan->total);
        $this->assertSame(76000, (int) $pesanan->detail()->sum('subtotal'));
    }

    public function test_menu_habis_atau_tidak_ada_ditolak_422_tanpa_membuat_pesanan(): void
    {
        $habis = Menu::factory()->habis()->create();

        $this->postJson('/api/pesanan', ['tipe_layanan' => 'dine_in', 'item' => [['menu_id' => $habis->id, 'jumlah' => 1]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('item.0.menu_id');

        $this->postJson('/api/pesanan', ['tipe_layanan' => 'dine_in', 'item' => [['menu_id' => 99999, 'jumlah' => 1]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('item.0.menu_id');

        $this->postJson('/api/pesanan', ['tipe_layanan' => 'naik_kuda', 'item' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipe_layanan', 'item']);

        $this->assertSame(0, Pesanan::count());
    }

    public function test_jumlah_per_menu_maksimal_20_termasuk_bila_dipecah(): void
    {
        $menu = Menu::factory()->create();

        $this->postJson('/api/pesanan', ['tipe_layanan' => 'dine_in', 'item' => [
            ['menu_id' => $menu->id, 'jumlah' => 15],
            ['menu_id' => $menu->id, 'jumlah' => 10],
        ]])->assertUnprocessable()->assertJsonValidationErrors('item.1.menu_id');

        $this->assertSame(0, Pesanan::count());
    }

    public function test_idempotency_key_mencegah_pesanan_ganda(): void
    {
        $menu = Menu::factory()->create();
        $isi = ['tipe_layanan' => 'dine_in', 'item' => [['menu_id' => $menu->id, 'jumlah' => 1]]];

        $kode = $this->postJson('/api/pesanan', $isi, ['Idempotency-Key' => 'abc-123'])->assertCreated()->json('data.kode');
        $this->postJson('/api/pesanan', $isi, ['Idempotency-Key' => 'abc-123'])->assertOk()->assertJsonPath('data.kode', $kode);

        $this->assertSame(1, Pesanan::count());

        // Kunci berbeda adalah pesanan baru.
        $this->postJson('/api/pesanan', $isi, ['Idempotency-Key' => 'xyz-789'])->assertCreated();
        $this->assertSame(2, Pesanan::count());
    }

    public function test_daftar_hanya_pesanan_sendiri_dan_bisa_difilter(): void
    {
        Pesanan::factory()->for($this->pelanggan)->denganDetail()->create();
        Pesanan::factory()->for($this->pelanggan)->status(StatusPesanan::Selesai)->denganDetail()->create();
        Pesanan::factory()->denganDetail()->create(); // milik orang lain

        $this->getJson('/api/pesanan')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/pesanan?status=selesai')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status.nilai', 'selesai');
        $this->getJson('/api/pesanan?status=ngawur')->assertUnprocessable();
    }

    public function test_pesanan_orang_lain_tidak_bisa_dilihat_dibatalkan_atau_dibayar(): void
    {
        $lain = Pesanan::factory()->status(StatusPesanan::MenungguPembayaran)->denganDetail()->create();

        $this->getJson("/api/pesanan/{$lain->kode}")->assertForbidden();
        $this->getJson("/api/pesanan/{$lain->kode}/status")->assertForbidden();
        $this->postJson("/api/pesanan/{$lain->kode}/batal")->assertForbidden();
        $this->post("/api/pesanan/{$lain->kode}/pembayaran", [], ['Accept' => 'application/json'])->assertForbidden();

        $this->assertSame(StatusPesanan::MenungguPembayaran, $lain->fresh()->status);
    }

    public function test_detail_dan_status_pesanan_sendiri(): void
    {
        $pesanan = Pesanan::factory()->for($this->pelanggan)->denganDetail()->create();

        $this->getJson("/api/pesanan/{$pesanan->kode}")
            ->assertOk()
            ->assertJsonPath('data.kode', $pesanan->kode)
            ->assertJsonPath('data.bisa_dibatalkan', true)
            ->assertJsonStructure(['data' => ['detail' => [['nama_menu', 'harga', 'jumlah', 'subtotal']]]]);

        $this->getJson("/api/pesanan/{$pesanan->kode}/status")
            ->assertOk()
            ->assertJsonPath('data.status', 'menunggu_verifikasi')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_batal_hanya_saat_status_mengizinkan(): void
    {
        $boleh = Pesanan::factory()->for($this->pelanggan)->denganDetail()->create();
        $tidak = Pesanan::factory()->for($this->pelanggan)->status(StatusPesanan::Diproses)->denganDetail()->create();

        $this->postJson("/api/pesanan/{$boleh->kode}/batal")->assertOk()->assertJsonPath('data.status.nilai', 'dibatalkan');
        $this->postJson("/api/pesanan/{$tidak->kode}/batal")->assertConflict();

        $this->assertSame(StatusPesanan::Diproses, $tidak->fresh()->status);
    }

    public function test_konfirmasi_pembayaran_menyimpan_bukti_di_disk_private(): void
    {
        Storage::fake('local');
        $pesanan = Pesanan::factory()->for($this->pelanggan)->status(StatusPesanan::MenungguPembayaran)->denganDetail()->create();

        $res = $this->post("/api/pesanan/{$pesanan->kode}/pembayaran", [
            'metode' => 'qris',
            'nama_pengirim' => 'Budi Santoso',
            'jumlah' => (string) $pesanan->total,
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $pembayaran = Pembayaran::firstOrFail();
        Storage::disk('local')->assertExists($pembayaran->bukti);
        $res->assertJsonPath('data.status.nilai', 'menunggu')
            ->assertJsonPath('data.bukti_url', route('api.pembayaran.bukti', $pembayaran->id))
            ->assertJsonMissingPath('data.bukti');

        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $pesanan->fresh()->status);

        // Bukti bisa dibuka pemiliknya lewat endpoint terproteksi.
        $this->get(route('api.pembayaran.bukti', $pembayaran->id), ['Accept' => 'application/json'])->assertOk();
    }

    public function test_pembayaran_dengan_jumlah_atau_file_salah_ditolak(): void
    {
        Storage::fake('local');
        $pesanan = Pesanan::factory()->for($this->pelanggan)->status(StatusPesanan::MenungguPembayaran)->denganDetail()->create();

        $this->post("/api/pesanan/{$pesanan->kode}/pembayaran", [
            'metode' => 'qris',
            'nama_pengirim' => 'Budi Santoso',
            'jumlah' => $pesanan->total - 1000,
            'bukti' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jumlah', 'bukti']);

        $this->assertSame(0, Pembayaran::count());
    }

    public function test_pembayaran_pada_status_yang_salah_409(): void
    {
        $pesanan = Pesanan::factory()->for($this->pelanggan)->denganDetail()->create(); // masih menunggu verifikasi

        $this->post("/api/pesanan/{$pesanan->kode}/pembayaran", ['metode' => 'qris'], ['Accept' => 'application/json'])
            ->assertConflict()
            ->assertJsonPath('message', 'Pesanan ini tidak sedang menunggu pembayaran (Menunggu verifikasi).');
    }

    public function test_bukti_pembayaran_orang_lain_tidak_bisa_dibuka(): void
    {
        Storage::fake('local');
        $pembayaran = Pembayaran::factory()->create(['status' => StatusPembayaran::Menunggu]);
        Storage::disk('local')->put($pembayaran->bukti, 'isi');

        $this->getJson(route('api.pembayaran.bukti', $pembayaran->id))->assertForbidden();
    }
}
