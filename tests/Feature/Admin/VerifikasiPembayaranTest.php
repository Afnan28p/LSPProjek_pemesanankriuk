<?php

namespace Tests\Feature\Admin;

use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use App\Support\VerifikasiPembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class VerifikasiPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $budi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Kriyuk']);
        $this->budi = User::factory()->create(['name' => 'Budi Santoso']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** Pesanan menunggu konfirmasi pembayaran beserta pembayarannya yang menunggu. */
    private function pembayaran(StatusPembayaran $status = StatusPembayaran::Menunggu, StatusPesanan $statusPesanan = StatusPesanan::MenungguKonfirmasiPembayaran, array $atribut = []): Pembayaran
    {
        $pesanan = Pesanan::factory()->for($this->budi, 'user')->status($statusPesanan)->denganDetail()->create();

        return Pembayaran::factory()->for($pesanan, 'pesanan')->create($atribut + ['status' => $status, 'jumlah' => $pesanan->total, 'nama_pengirim' => 'Budi S']);
    }

    private function sebagaiAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_tamu_dan_pelanggan_tidak_bisa_mengakses(): void
    {
        $b = $this->pembayaran();
        $semua = [['get', '/admin/pembayaran'], ['get', "/admin/pembayaran/{$b->id}"], ['post', "/admin/pembayaran/{$b->id}/terima"], ['post', "/admin/pembayaran/{$b->id}/tolak"]];

        foreach ($semua as [$metode, $url]) {
            $this->{$metode}($url)->assertRedirect(route('login'));
            $this->actingAs($this->budi)->{$metode}($url, ['catatan' => 'Foto buram sekali'])->assertForbidden();
            auth()->logout();
        }

        $this->assertSame(StatusPembayaran::Menunggu, $b->fresh()->status);
    }

    // ---- daftar --------------------------------------------------------------------------------

    public function test_tab_bawaan_menunggu_dengan_jumlah_dan_kolom(): void
    {
        $menunggu = $this->pembayaran(atribut: ['metode' => 'qris', 'nama_pengirim' => 'Budi Pengirim']);
        $diterima = $this->pembayaran(StatusPembayaran::Diterima, StatusPesanan::Diproses);
        $ditolak = $this->pembayaran(StatusPembayaran::Ditolak, StatusPesanan::MenungguPembayaran, ['catatan_admin' => 'Foto buram']);

        $this->sebagaiAdmin()->get('/admin/pembayaran')
            ->assertOk()
            ->assertSee($menunggu->pesanan->kode)
            ->assertSee('Budi Santoso')->assertSee('QRIS')->assertSee('Budi Pengirim')
            ->assertSee(rupiah($menunggu->jumlah))
            ->assertDontSee($diterima->pesanan->kode)->assertDontSee($ditolak->pesanan->kode)
            ->assertSeeInOrder(['Menunggu', '1', 'Diterima', '1', 'Ditolak', '1']);

        $this->get('/admin/pembayaran?status=diterima')->assertSee($diterima->pesanan->kode)->assertDontSee($menunggu->pesanan->kode);
        $this->get('/admin/pembayaran?status=ditolak')->assertSee($ditolak->pesanan->kode)->assertSee('Foto buram');
        $this->get('/admin/pembayaran?status=sembarang')->assertSee($menunggu->pesanan->kode);
    }

    public function test_jumlah_yang_tidak_sama_dengan_total_ditandai_merah_dan_diberi_kata_beda(): void
    {
        $sama = $this->pembayaran();
        $this->sebagaiAdmin()->get('/admin/pembayaran')->assertDontSee('(beda)');

        $beda = $this->pembayaran(atribut: ['jumlah' => 12345]);
        $this->get('/admin/pembayaran')->assertSee('(beda)')->assertSee('text-destructive-text', false)->assertSee('Rp 12.345');
        $this->get(route('admin.pembayaran.show', $beda))->assertSee('Jumlah tidak sama dengan total pesanan');
        $this->get(route('admin.pembayaran.show', $sama))->assertDontSee('Jumlah tidak sama dengan total pesanan');
    }

    public function test_cari_kode_atau_nama_pengirim_dan_antrean_terlama_dulu(): void
    {
        $lama = $this->pembayaran(atribut: ['nama_pengirim' => 'Pengirim Lama', 'created_at' => now()->subDay()]);
        $baru = $this->pembayaran(atribut: ['nama_pengirim' => 'Pengirim Baru']);

        $this->sebagaiAdmin()->get('/admin/pembayaran')->assertSeeInOrder(['Pengirim Lama', 'Pengirim Baru']);
        $this->get('/admin/pembayaran?q=Baru')->assertSee($baru->pesanan->kode)->assertDontSee($lama->pesanan->kode);
        $this->get('/admin/pembayaran?q='.$lama->pesanan->kode)->assertSee('Pengirim Lama')->assertDontSee('Pengirim Baru');
        $this->get('/admin/pembayaran?q=%25')->assertSee('Tidak ada pembayaran yang cocok');
    }

    public function test_daftar_tanpa_lazy_loading_dan_jumlah_query_tetap(): void
    {
        $this->pembayaran();
        DB::enableQueryLog();
        $this->sebagaiAdmin()->get('/admin/pembayaran')->assertOk();
        $awal = count(DB::getQueryLog());

        for ($i = 0; $i < 5; $i++) {
            $this->pembayaran();
        }
        DB::flushQueryLog();
        $this->get('/admin/pembayaran')->assertOk();

        $this->assertSame($awal, count(DB::getQueryLog()));
    }

    // ---- detail --------------------------------------------------------------------------------

    public function test_detail_menampilkan_bukti_dari_rute_private_dan_info_pesanan(): void
    {
        $b = $this->pembayaran();

        $this->sebagaiAdmin()->get(route('admin.pembayaran.show', $b))
            ->assertOk()
            ->assertSee(route('pembayaran.bukti', $b), false)
            ->assertSee('Perbesar bukti pembayaran')
            ->assertSee('bukti-besar', false)
            ->assertSee($b->pesanan->kode)->assertSee('Budi Santoso')->assertSee('Terima pembayaran')->assertSee('Tolak pembayaran')
            ->assertDontSee($b->bukti);
    }

    public function test_detail_pembayaran_yang_sudah_diverifikasi_tanpa_tombol_aksi(): void
    {
        $b = $this->pembayaran(StatusPembayaran::Diterima, StatusPesanan::Diproses);

        $this->sebagaiAdmin()->get(route('admin.pembayaran.show', $b))->assertOk()->assertDontSee('Terima pembayaran')->assertDontSee('Tolak pembayaran');
    }

    public function test_admin_bisa_membuka_file_bukti_lewat_rute_private(): void
    {
        $path = UploadedFile::fake()->image('b.jpg')->store('bukti-pembayaran', 'local');
        $b = $this->pembayaran(atribut: ['bukti' => $path]);

        $this->sebagaiAdmin()->get(route('pembayaran.bukti', $b))->assertOk();
    }

    // ---- terima --------------------------------------------------------------------------------

    public function test_terima_mengubah_pembayaran_dan_pesanan(): void
    {
        Carbon::setTestNow('2026-11-25 15:00:00');
        $b = $this->pembayaran();

        $this->sebagaiAdmin()->post(route('admin.pembayaran.terima', $b))
            ->assertSessionHas('success', "Pembayaran pesanan {$b->pesanan->kode} diterima. Pesanan sekarang diproses.");

        $b->refresh();
        $this->assertSame(StatusPembayaran::Diterima, $b->status);
        $this->assertSame($this->admin->id, $b->diverifikasi_oleh);
        $this->assertTrue($b->diverifikasi_pada->equalTo('2026-11-25 15:00:00'));
        $this->assertNull($b->catatan_admin);
        $this->assertSame(StatusPesanan::Diproses, $b->pesanan->fresh()->status);
    }

    public function test_aksi_kembali_ke_daftar_dengan_filter_atau_ke_detail(): void
    {
        $b = $this->pembayaran();
        $this->sebagaiAdmin()->post(route('admin.pembayaran.terima', $b), ['status' => 'menunggu', 'q' => 'Budi', 'page' => 2])
            ->assertRedirect(route('admin.pembayaran.index', ['status' => 'menunggu', 'q' => 'Budi', 'page' => 2]));

        $c = $this->pembayaran();
        $this->post(route('admin.pembayaran.terima', ['pembayaran' => $c, 'ke' => 'detail']))->assertRedirect(route('admin.pembayaran.show', $c));
    }

    // ---- tolak ---------------------------------------------------------------------------------

    public function test_tolak_mengubah_pembayaran_dan_mengembalikan_pesanan_ke_menunggu_pembayaran(): void
    {
        $b = $this->pembayaran();

        $this->sebagaiAdmin()->post(route('admin.pembayaran.tolak', $b), ['catatan' => 'Foto buram, nominal tidak terbaca'])
            ->assertSessionHas('success');

        $b->refresh();
        $this->assertSame(StatusPembayaran::Ditolak, $b->status);
        $this->assertSame('Foto buram, nominal tidak terbaca', $b->catatan_admin);
        $this->assertSame($this->admin->id, $b->diverifikasi_oleh);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $b->pesanan->fresh()->status);
    }

    public function test_tolak_tanpa_catatan_atau_terlalu_pendek_ditolak_dan_tidak_mengubah_apa_pun(): void
    {
        $b = $this->pembayaran();

        $this->sebagaiAdmin()->post(route('admin.pembayaran.tolak', $b), ['catatan' => '', 'status' => 'menunggu'])
            ->assertRedirect(route('admin.pembayaran.index', ['status' => 'menunggu']))
            ->assertSessionHasErrors(['catatan' => 'Catatan penolakan wajib diisi.'])
            ->assertSessionHas('tolak_gagal', $b->id);
        $this->post(route('admin.pembayaran.tolak', $b), ['catatan' => 'abc'])->assertSessionHasErrors('catatan');
        $this->post(route('admin.pembayaran.tolak', $b), ['catatan' => 'abc', 'ke' => 'detail'])->assertRedirect(route('admin.pembayaran.show', $b));

        $this->assertSame(StatusPembayaran::Menunggu, $b->fresh()->status);
        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $b->pesanan->fresh()->status);
    }

    public function test_catatan_penolakan_terlihat_pelanggan_di_form_bayar_ulang(): void
    {
        $b = $this->pembayaran();
        $this->sebagaiAdmin()->post(route('admin.pembayaran.tolak', $b), ['catatan' => 'Nominal tidak sesuai bukti']);

        $this->actingAs($this->budi)->get(route('pesanan.bayar', $b->pesanan))
            ->assertOk()->assertSee('Pembayaran sebelumnya ditolak')->assertSee('Nominal tidak sesuai bukti');
    }

    // ---- verifikasi ganda dan status salah -----------------------------------------------------

    public function test_menerima_dua_kali_hanya_berhasil_sekali(): void
    {
        $b = $this->pembayaran();

        $this->sebagaiAdmin()->post(route('admin.pembayaran.terima', $b))->assertSessionHas('success');
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.pembayaran.terima', $b))
            ->assertSessionHas('error', 'Pembayaran ini sudah diverifikasi admin lain.')->assertSessionMissing('success');

        $this->assertSame($this->admin->id, $b->fresh()->diverifikasi_oleh);
    }

    public function test_pembayaran_yang_sudah_diterima_tidak_bisa_ditolak_belakangan(): void
    {
        $b = $this->pembayaran();

        $this->sebagaiAdmin()->post(route('admin.pembayaran.terima', $b));
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.pembayaran.tolak', $b), ['catatan' => 'Terlambat menolak'])
            ->assertSessionHas('error');

        $this->assertSame(StatusPembayaran::Diterima, $b->fresh()->status);
        $this->assertSame(StatusPesanan::Diproses, $b->pesanan->fresh()->status);
        $this->assertNull($b->fresh()->catatan_admin);
    }

    public static function kondisiTidakSah(): array
    {
        return [
            'pembayaran sudah diterima' => [StatusPembayaran::Diterima, StatusPesanan::Diproses],
            'pembayaran sudah ditolak' => [StatusPembayaran::Ditolak, StatusPesanan::MenungguPembayaran],
            // Pesanan dibatalkan/selesai di luar sepengetahuan admin: pembayaran menunggu tidak boleh menghidupkannya lagi.
            'pesanan sudah selesai' => [StatusPembayaran::Menunggu, StatusPesanan::Selesai],
            'pesanan sudah diproses' => [StatusPembayaran::Menunggu, StatusPesanan::Diproses],
            'pesanan menunggu pembayaran' => [StatusPembayaran::Menunggu, StatusPesanan::MenungguPembayaran],
            'pesanan dibatalkan' => [StatusPembayaran::Menunggu, StatusPesanan::Dibatalkan],
        ];
    }

    #[DataProvider('kondisiTidakSah')]
    public function test_terima_dan_tolak_ditolak_pada_kondisi_yang_tidak_sah(StatusPembayaran $statusBayar, StatusPesanan $statusPesanan): void
    {
        $b = $this->pembayaran($statusBayar, $statusPesanan);

        $this->sebagaiAdmin()->post(route('admin.pembayaran.terima', $b))->assertSessionHas('error');
        $this->post(route('admin.pembayaran.tolak', $b), ['catatan' => 'Alasan yang cukup'])->assertSessionHas('error');

        $this->assertSame($statusBayar, $b->fresh()->status);
        $this->assertSame($statusPesanan, $b->pesanan->fresh()->status);
    }

    public function test_objek_usang_tidak_menimpa_perubahan_admin_lain_dan_tidak_ada_perubahan_setengah_jalan(): void
    {
        $b = $this->pembayaran();
        $usang = Pembayaran::query()->findOrFail($b->id);

        $this->assertTrue((new VerifikasiPembayaran)->tolak(Pembayaran::query()->findOrFail($b->id), $this->admin, 'Ditolak lebih dulu'));
        $this->assertFalse((new VerifikasiPembayaran)->terima($usang, User::factory()->admin()->create()));
        $this->assertSame(StatusPembayaran::Ditolak, $usang->status);

        $this->assertSame(StatusPesanan::MenungguPembayaran, $b->pesanan->fresh()->status);
    }

    public function test_dua_tabel_diubah_atomik_bila_salah_satu_gagal_keduanya_batal(): void
    {
        $b = $this->pembayaran();

        Pesanan::updating(fn () => throw new RuntimeException('gagal memperbarui pesanan'));

        try {
            $this->sebagaiAdmin()->post(route('admin.pembayaran.terima', $b))->assertStatus(500);
        } finally {
            Pesanan::flushEventListeners();
        }

        // Pembayaran sempat di-update lebih dulu di dalam transaksi, tetapi ikut dibatalkan (rollback).
        $this->assertSame(StatusPembayaran::Menunggu, $b->fresh()->status);
        $this->assertNull($b->fresh()->diverifikasi_oleh);
    }

    // ---- alur lengkap termasuk unggah ulang ----------------------------------------------------

    public function test_alur_lengkap_tolak_unggah_ulang_terima_dan_selesai(): void
    {
        $pesanan = Pesanan::factory()->for($this->budi, 'user')->status(StatusPesanan::MenungguVerifikasi)->denganDetail()->create();
        $bukti = fn () => UploadedFile::fake()->image('bukti.jpg')->size(100);
        $data = fn () => ['metode' => 'transfer_bank', 'nama_pengirim' => 'Budi S', 'jumlah' => (string) $pesanan->total, 'bukti' => $bukti()];

        // Admin menerima pesanan, Budi membayar.
        $this->actingAs($this->admin)->post(route('admin.pesanan.terima', $pesanan));
        $this->actingAs($this->budi)->post(route('pesanan.bayar.simpan', $pesanan), $data())->assertSessionHas('success');
        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $pesanan->fresh()->status);

        // Admin menolak pembayaran: pesanan kembali menunggu pembayaran dan Budi boleh membayar lagi.
        $pertama = Pembayaran::query()->sole();
        $this->actingAs($this->admin)->post(route('admin.pembayaran.tolak', $pertama), ['catatan' => 'Foto buram sekali']);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $pesanan->fresh()->status);

        $this->actingAs($this->budi)->get(route('pesanan.show', $pesanan))->assertSee('Unggah ulang bukti');
        $this->post(route('pesanan.bayar.simpan', $pesanan), $data())->assertSessionHas('success');
        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $pesanan->fresh()->status);

        // Admin menerima pembayaran kedua, lalu menandai pesanan selesai.
        $kedua = Pembayaran::query()->latest('id')->first();
        $this->assertNotSame($pertama->id, $kedua->id);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.terima', $kedua));
        $this->assertSame(StatusPesanan::Diproses, $pesanan->fresh()->status);

        $this->post(route('admin.pesanan.selesai', $pesanan));
        $this->assertSame(StatusPesanan::Selesai, $pesanan->fresh()->status);

        // Riwayat pembayaran: yang pertama tetap tercatat ditolak, yang kedua diterima.
        $this->assertSame(StatusPembayaran::Ditolak, $pertama->fresh()->status);
        $this->assertSame(StatusPembayaran::Diterima, $kedua->fresh()->status);
    }

    public function test_badge_sidebar_pembayaran_berkurang_setelah_diverifikasi(): void
    {
        $b = $this->pembayaran();
        $this->pembayaran();

        $this->sebagaiAdmin()->get('/admin')->assertSee('$store.menunggu.pembayaran">2</span>', false);
        $this->post(route('admin.pembayaran.terima', $b));
        $this->get('/admin')->assertSee('$store.menunggu.pembayaran">1</span>', false);
    }
}
