<?php

namespace Tests\Feature\Api;

use App\Enums\StatusAkun;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pengumuman;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        Sanctum::actingAs($this->admin);
    }

    public function test_ringkasan_berisi_angka_dashboard(): void
    {
        User::factory()->menunggu()->count(2)->create();
        Pesanan::factory()->denganDetail()->create();

        $this->getJson('/api/admin/ringkasan')
            ->assertOk()
            ->assertJsonPath('data.ringkasan.akun_menunggu', 2)
            ->assertJsonPath('data.ringkasan.pesanan_menunggu', 1)
            ->assertJsonStructure(['data' => ['ringkasan', 'menunggu', 'menu_terlaris', 'pendapatan_tujuh_hari']]);
    }

    public function test_verifikasi_akun_terima_tolak_dan_verifikasi_ganda(): void
    {
        $a = User::factory()->menunggu()->create();
        $b = User::factory()->menunggu()->create();

        $this->getJson('/api/admin/akun')->assertOk()->assertJsonCount(2, 'data');

        $this->postJson("/api/admin/akun/{$a->id}/terima")->assertOk()->assertJsonPath('data.status_akun.nilai', 'diterima');
        $this->assertSame($this->admin->id, $a->fresh()->diverifikasi_oleh);

        $this->postJson("/api/admin/akun/{$b->id}/tolak", ['alasan' => ''])->assertUnprocessable()->assertJsonValidationErrors('alasan');
        $this->postJson("/api/admin/akun/{$b->id}/tolak", ['alasan' => 'Nomor HP tidak aktif.'])->assertOk();
        $this->assertSame(StatusAkun::Ditolak, $b->fresh()->status_akun);

        // Akun yang sudah diverifikasi: admin kedua mendapat 409, status tidak berubah.
        $this->postJson("/api/admin/akun/{$b->id}/terima")->assertConflict();
        $this->assertSame(StatusAkun::Ditolak, $b->fresh()->status_akun);

        // Akun admin tidak bisa diverifikasi.
        $this->postJson("/api/admin/akun/{$this->admin->id}/terima")->assertForbidden();
    }

    public function test_verifikasi_pesanan_alur_dan_transisi_tidak_sah(): void
    {
        $pesanan = Pesanan::factory()->denganDetail()->create();

        $this->getJson('/api/admin/pesanan')->assertOk()->assertJsonPath('data.0.kode', $pesanan->kode)
            ->assertJsonStructure(['data' => [['pelanggan' => ['nama', 'email', 'no_hp']]]]);

        // Belum diproses: tidak bisa langsung ditandai selesai.
        $this->postJson("/api/admin/pesanan/{$pesanan->kode}/selesai")->assertConflict();

        $this->postJson("/api/admin/pesanan/{$pesanan->kode}/terima")->assertOk()->assertJsonPath('data.status.nilai', 'menunggu_pembayaran');

        // Sudah diterima: menolak sekarang adalah verifikasi ganda.
        $this->postJson("/api/admin/pesanan/{$pesanan->kode}/tolak", ['alasan' => 'Stok habis hari ini.'])->assertConflict();
        $this->assertSame(StatusPesanan::MenungguPembayaran, $pesanan->fresh()->status);

        $this->getJson('/api/admin/pesanan?status=ngawur')->assertUnprocessable();
        $this->getJson('/api/admin/pesanan?status=semua&dari=2026-13-01')->assertUnprocessable();
    }

    public function test_tolak_pesanan_wajib_alasan(): void
    {
        $pesanan = Pesanan::factory()->denganDetail()->create();

        $this->postJson("/api/admin/pesanan/{$pesanan->kode}/tolak")->assertUnprocessable()->assertJsonValidationErrors('alasan');
        $this->postJson("/api/admin/pesanan/{$pesanan->kode}/tolak", ['alasan' => 'Menu sedang habis.'])
            ->assertOk()
            ->assertJsonPath('data.alasan_penolakan', 'Menu sedang habis.');
    }

    public function test_verifikasi_pembayaran_terima_dan_tolak_mengubah_dua_tabel(): void
    {
        $diterima = Pesanan::factory()->status(StatusPesanan::MenungguKonfirmasiPembayaran)->denganDetail()->create();
        $bayarA = Pembayaran::factory()->for($diterima)->create();
        $ditolak = Pesanan::factory()->status(StatusPesanan::MenungguKonfirmasiPembayaran)->denganDetail()->create();
        $bayarB = Pembayaran::factory()->for($ditolak)->create();

        $this->getJson('/api/admin/pembayaran')->assertOk()->assertJsonCount(2, 'data');

        $this->postJson("/api/admin/pembayaran/{$bayarA->id}/terima")->assertOk()->assertJsonPath('data.status.nilai', 'diterima');
        $this->assertSame(StatusPesanan::Diproses, $diterima->fresh()->status);

        $this->postJson("/api/admin/pembayaran/{$bayarB->id}/tolak", ['catatan' => 'Foto bukti buram.'])->assertOk();
        $this->assertSame(StatusPembayaran::Ditolak, $bayarB->fresh()->status);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $ditolak->fresh()->status);

        // Verifikasi ganda.
        $this->postJson("/api/admin/pembayaran/{$bayarA->id}/tolak", ['catatan' => 'Terlambat menolak.'])->assertConflict();
    }

    public function test_admin_bisa_membuka_bukti_pembayaran_pelanggan(): void
    {
        Storage::fake('local');
        $pembayaran = Pembayaran::factory()->create();
        Storage::disk('local')->put($pembayaran->bukti, 'isi');

        $this->get(route('api.pembayaran.bukti', $pembayaran->id), ['Accept' => 'application/json'])->assertOk();
    }

    public function test_crud_pengumuman_termasuk_file(): void
    {
        Storage::fake('public');

        $id = $this->post('/api/admin/pengumuman', [
            'judul' => 'Promo Paket Hemat',
            'ringkasan' => 'Paket hemat turun harga setiap Senin.',
            'isi' => 'Setiap Senin, Paket Kriyuk Hemat 1 turun harga menjadi Rp 22.000.',
            'gambar' => UploadedFile::fake()->image('promo.jpg'),
            'aksi' => 'draf',
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draf')
            ->assertJsonPath('data.isi', 'Setiap Senin, Paket Kriyuk Hemat 1 turun harga menjadi Rp 22.000.')
            ->json('data.id');

        $lama = Pengumuman::findOrFail($id)->gambar;
        Storage::disk('public')->assertExists($lama);

        // Draf tidak terlihat publik.
        $this->getJson('/api/pengumuman/'.Pengumuman::findOrFail($id)->slug)->assertNotFound();

        // Ubah dengan file: POST + _method=PUT (multipart).
        $this->post("/api/admin/pengumuman/{$id}", [
            '_method' => 'PUT',
            'judul' => 'Promo Paket Hemat Senin',
            'ringkasan' => 'Paket hemat turun harga setiap Senin.',
            'isi' => 'Setiap Senin, Paket Kriyuk Hemat 1 turun harga menjadi Rp 22.000.',
            'gambar' => UploadedFile::fake()->image('baru.jpg'),
            'aksi' => 'terbit',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.status', 'terbit');

        Storage::disk('public')->assertMissing($lama);
        $baru = Pengumuman::findOrFail($id)->gambar;

        $this->getJson('/api/admin/pengumuman')->assertOk()->assertJsonPath('data.0.judul', 'Promo Paket Hemat Senin');

        $this->deleteJson("/api/admin/pengumuman/{$id}")->assertOk();
        Storage::disk('public')->assertMissing($baru);
        $this->assertSame(0, Pengumuman::count());
    }

    public function test_pengumuman_youtube_hanya_dari_youtube(): void
    {
        $this->postJson('/api/admin/pengumuman', [
            'judul' => 'Video promo baru', 'ringkasan' => 'Tonton video promo kami.', 'isi' => 'Video promo terbaru ada di tautan berikut.',
            'video_url' => 'https://contoh-jahat.com/watch?v=abc', 'aksi' => 'terbit',
        ])->assertUnprocessable()->assertJsonValidationErrors('video_url');
    }

    public function test_crud_menu_soft_delete_pulihkan_dan_ubah_status(): void
    {
        Storage::fake('public');
        $kategori = Kategori::factory()->create();

        $id = $this->post('/api/admin/menu', [
            'kategori_id' => $kategori->id,
            'nama' => 'Ayam Geprek Kriyuk',
            'deskripsi' => 'Ayam goreng tepung digeprek dengan sambal bawang.',
            'harga' => 'Rp 25.000',
            'gambar' => UploadedFile::fake()->image('geprek.jpg'),
            'tersedia' => '1',
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.harga', 25000)
            ->json('data.id');

        $this->putJson("/api/admin/menu/{$id}", [
            'kategori_id' => $kategori->id, 'nama' => 'Ayam Geprek Kriyuk', 'deskripsi' => 'Ayam goreng tepung digeprek dengan sambal bawang.',
            'harga' => 27000, 'tersedia' => true,
        ])->assertOk()->assertJsonPath('data.harga', 27000);

        $this->patchJson("/api/admin/menu/{$id}/status", ['tersedia' => false])->assertOk()->assertJsonPath('data.tersedia', false);
        $this->patchJson("/api/admin/menu/{$id}/status", [])->assertUnprocessable();

        $this->deleteJson("/api/admin/menu/{$id}")->assertOk();
        $this->assertSoftDeleted('menu', ['id' => $id]);
        $this->getJson('/api/admin/menu?terhapus=1')->assertOk()->assertJsonPath('data.0.id', $id);

        $this->postJson("/api/admin/menu/{$id}/pulihkan")->assertOk();
        $this->assertNotSoftDeleted('menu', ['id' => $id]);
    }

    public function test_kategori_yang_masih_punya_menu_tidak_bisa_dihapus(): void
    {
        $id = $this->postJson('/api/admin/kategori', ['nama' => 'Camilan', 'urutan' => 7])->assertCreated()->json('data.id');
        $this->putJson("/api/admin/kategori/{$id}", ['nama' => 'Camilan Gurih'])->assertOk()->assertJsonPath('data.nama', 'Camilan Gurih');

        Menu::factory()->create(['kategori_id' => $id])->delete();

        $this->deleteJson("/api/admin/kategori/{$id}")->assertConflict();
        $this->assertDatabaseHas('kategori', ['id' => $id]);
    }

    public function test_aksi_admin_tanpa_role_admin_ditolak(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $pesanan = Pesanan::factory()->denganDetail()->create();

        $this->postJson("/api/admin/pesanan/{$pesanan->kode}/terima")->assertForbidden();
        $this->postJson('/api/admin/kategori', ['nama' => 'Coba'])->assertForbidden();
        $this->assertSame(StatusPesanan::MenungguVerifikasi, $pesanan->fresh()->status);
    }
}
