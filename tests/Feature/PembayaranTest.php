<?php

namespace Tests\Feature;

use App\Enums\MetodePembayaran;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPesanan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    private Pesanan $pesanan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->a = User::factory()->create(['name' => 'Pelanggan A']);
        $this->b = User::factory()->create(['name' => 'Pelanggan B']);
        $this->pesanan = $this->buatPesanan(StatusPesanan::MenungguPembayaran);
    }

    private function buatPesanan(StatusPesanan $status, ?User $pemilik = null): Pesanan
    {
        return Pesanan::factory()->for($pemilik ?? $this->a, 'user')->status($status)->denganDetail()->create();
    }

    private function data(array $ganti = []): array
    {
        return $ganti + [
            'metode' => 'transfer_bank',
            'nama_pengirim' => 'Pelanggan A',
            'jumlah' => (string) $this->pesanan->total,
            'bukti' => UploadedFile::fake()->image('bukti.jpg', 300, 200)->size(300),
        ];
    }

    private function bayar(array $ganti = [], ?Pesanan $pesanan = null, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->a)->post(route('pesanan.bayar.simpan', $pesanan ?? $this->pesanan), $this->data($ganti));
    }

    // ---- halaman bayar -------------------------------------------------------------------------

    public function test_halaman_bayar_menampilkan_total_dan_instruksi_semua_metode(): void
    {
        $this->actingAs($this->a)->get(route('pesanan.bayar', $this->pesanan))
            ->assertOk()
            ->assertSee('Total yang harus dibayar')
            ->assertSee(rupiah($this->pesanan->total))
            ->assertSee('Transfer bank')->assertSee('QRIS')->assertSee('E-wallet')
            ->assertSee('1234567890')
            ->assertSee('Salin nomor rekening')
            ->assertSee('contoh untuk demo')
            ->assertSee('images/qris-contoh.svg', false)
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_gambar_qris_contoh_tersedia(): void
    {
        $this->assertFileExists(public_path('images/qris-contoh.svg'));
    }

    public static function statusSelainMenungguPembayaran(): array
    {
        return [
            'menunggu verifikasi' => [StatusPesanan::MenungguVerifikasi],
            'menunggu konfirmasi' => [StatusPesanan::MenungguKonfirmasiPembayaran],
            'diproses' => [StatusPesanan::Diproses],
            'selesai' => [StatusPesanan::Selesai],
            'ditolak' => [StatusPesanan::Ditolak],
            'dibatalkan' => [StatusPesanan::Dibatalkan],
        ];
    }

    #[DataProvider('statusSelainMenungguPembayaran')]
    public function test_halaman_bayar_ditolak_pada_status_yang_salah(StatusPesanan $status): void
    {
        $pesanan = $this->buatPesanan($status);

        $this->actingAs($this->a)->get(route('pesanan.bayar', $pesanan))
            ->assertRedirect(route('pesanan.show', $pesanan))
            ->assertSessionHas('error');
    }

    public function test_orang_lain_tamu_dan_admin_tidak_bisa_membuka_halaman_bayar(): void
    {
        $this->actingAs($this->b)->get(route('pesanan.bayar', $this->pesanan))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('pesanan.bayar', $this->pesanan))->assertForbidden();

        auth()->logout();
        $this->get(route('pesanan.bayar', $this->pesanan))->assertRedirect(route('login'));
    }

    public function test_catatan_admin_dari_pembayaran_yang_ditolak_tampil_di_atas_form(): void
    {
        Pembayaran::factory()->for($this->pesanan, 'pesanan')->create([
            'status' => StatusPembayaran::Ditolak,
            'catatan_admin' => 'Foto buram, nominal tidak terbaca',
            'jumlah' => $this->pesanan->total,
        ]);

        $this->actingAs($this->a)->get(route('pesanan.bayar', $this->pesanan))
            ->assertSee('Pembayaran sebelumnya ditolak')
            ->assertSee('Foto buram, nominal tidak terbaca');
    }

    public function test_tanpa_penolakan_tidak_ada_blok_catatan_admin(): void
    {
        $this->actingAs($this->a)->get(route('pesanan.bayar', $this->pesanan))->assertDontSee('Pembayaran sebelumnya ditolak');
    }

    // ---- bayar ---------------------------------------------------------------------------------

    public function test_bayar_valid_membuat_pembayaran_dan_mengubah_status(): void
    {
        $respons = $this->bayar(['metode' => 'qris', 'nama_pengirim' => 'Budi Santoso']);

        $respons->assertRedirect(route('pesanan.show', $this->pesanan))->assertSessionHas('success');

        $bayar = Pembayaran::query()->sole();
        $this->assertSame($this->pesanan->id, $bayar->pesanan_id);
        $this->assertSame(MetodePembayaran::Qris, $bayar->metode);
        $this->assertSame('Budi Santoso', $bayar->nama_pengirim);
        $this->assertSame($this->pesanan->total, $bayar->jumlah);
        $this->assertSame(StatusPembayaran::Menunggu, $bayar->status);
        $this->assertNull($bayar->diverifikasi_oleh);

        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $this->pesanan->fresh()->status);
    }

    public function test_bukti_disimpan_di_disk_private_dengan_nama_acak(): void
    {
        $this->bayar(['bukti' => UploadedFile::fake()->image('KTP-rahasia-saya.png')->size(100)]);

        $path = Pembayaran::query()->sole()->bukti;

        $this->assertStringStartsWith('bukti-pembayaran/', $path);
        $this->assertStringNotContainsString('KTP', $path);
        $this->assertMatchesRegularExpression('#^bukti-pembayaran/[A-Za-z0-9]{40}\.(png|jpg|jpeg|webp)$#', $path);
        Storage::disk('local')->assertExists($path);
        // Bukan folder publik: tidak ada akses langsung lewat URL.
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    public function test_jumlah_boleh_ditulis_dengan_pemisah_ribuan_atau_rp(): void
    {
        $ditulis = 'Rp '.number_format($this->pesanan->total, 0, ',', '.');

        $this->bayar(['jumlah' => $ditulis])->assertSessionHasNoErrors();

        $this->assertSame($this->pesanan->total, Pembayaran::query()->sole()->jumlah);
    }

    public function test_jumlah_yang_salah_ditolak_dengan_pesan_jelas(): void
    {
        $salah = $this->pesanan->total - 1000;

        $this->bayar(['jumlah' => (string) $salah])
            ->assertSessionHasErrors(['jumlah' => 'Jumlah yang kamu isi ('.rupiah($salah).') tidak sama dengan total pesanan ('.rupiah($this->pesanan->total).'). Isi jumlah yang tepat sesuai total.']);

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $this->pesanan->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_jumlah_lebih_besar_atau_bukan_angka_ditolak(): void
    {
        $this->bayar(['jumlah' => (string) ($this->pesanan->total + 1)])->assertSessionHasErrors('jumlah');
        $this->bayar(['jumlah' => 'abc'])->assertSessionHasErrors('jumlah');
        $this->bayar(['jumlah' => ''])->assertSessionHasErrors('jumlah');
        $this->bayar(['jumlah' => '0'])->assertSessionHasErrors('jumlah');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_file_bukan_gambar_ditolak(): void
    {
        $this->bayar(['bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors(['bukti' => 'Bukti pembayaran harus berupa gambar JPG, PNG, atau WebP.']);

        $this->bayar(['bukti' => UploadedFile::fake()->create('skrip.php', 1, 'text/x-php')])->assertSessionHasErrors('bukti');
        $this->bayar(['bukti' => UploadedFile::fake()->create('gambar.svg', 1, 'image/svg+xml')])->assertSessionHasErrors('bukti');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_gambar_lebih_dari_2_mb_ditolak_dan_tepat_2_mb_diterima(): void
    {
        $this->bayar(['bukti' => UploadedFile::fake()->image('besar.jpg')->size(2049)])
            ->assertSessionHasErrors(['bukti' => 'Ukuran bukti pembayaran maksimal 2 MB. Perkecil gambarnya, lalu unggah lagi.']);

        $this->assertDatabaseCount('pembayaran', 0);

        $this->bayar(['bukti' => UploadedFile::fake()->image('pas.jpg')->size(2048)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pembayaran', 1);
    }

    public function test_format_jpg_png_dan_webp_diterima(): void
    {
        foreach (['a.jpg', 'a.png', 'a.webp'] as $nama) {
            $pesanan = $this->buatPesanan(StatusPesanan::MenungguPembayaran);

            $this->bayar(['jumlah' => (string) $pesanan->total, 'bukti' => UploadedFile::fake()->image($nama)->size(50)], $pesanan)
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('pembayaran', 3);
    }

    public function test_isian_wajib_dan_metode_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->a)->post(route('pesanan.bayar.simpan', $this->pesanan), [])
            ->assertSessionHasErrors(['metode', 'nama_pengirim', 'jumlah', 'bukti']);

        $this->bayar(['metode' => 'kartu_kredit'])->assertSessionHasErrors('metode');
        $this->bayar(['nama_pengirim' => 'Al'])->assertSessionHasErrors('nama_pengirim');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    #[DataProvider('statusSelainMenungguPembayaran')]
    public function test_tidak_bisa_bayar_pada_status_yang_salah(StatusPesanan $status): void
    {
        $pesanan = $this->buatPesanan($status);

        $this->bayar(['jumlah' => (string) $pesanan->total], $pesanan)
            ->assertRedirect(route('pesanan.show', $pesanan))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame($status, $pesanan->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_orang_lain_dan_tamu_tidak_bisa_membayar_pesanan_ini(): void
    {
        $this->bayar([], null, $this->b)->assertForbidden();
        $this->bayar([], null, User::factory()->admin()->create())->assertForbidden();

        auth()->logout();
        $this->post(route('pesanan.bayar.simpan', $this->pesanan), $this->data())->assertRedirect(route('login'));

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $this->pesanan->fresh()->status);
    }

    public function test_kirim_dua_kali_hanya_membuat_satu_pembayaran(): void
    {
        $this->bayar()->assertSessionHas('success');
        $kedua = $this->bayar();

        $kedua->assertSessionHas('error')->assertSessionMissing('success');
        $this->assertDatabaseCount('pembayaran', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_kegagalan_di_tengah_transaksi_membatalkan_status_dan_menghapus_file(): void
    {
        Pembayaran::creating(fn () => throw new RuntimeException('gagal menyimpan pembayaran'));

        try {
            $this->bayar()->assertStatus(500);
        } finally {
            Pembayaran::flushEventListeners();
        }

        $this->assertDatabaseCount('pembayaran', 0);
        $this->assertSame(StatusPesanan::MenungguPembayaran, $this->pesanan->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unggah_ulang_setelah_pembayaran_ditolak_membuat_pembayaran_kedua(): void
    {
        Pembayaran::factory()->for($this->pesanan, 'pesanan')->create([
            'status' => StatusPembayaran::Ditolak,
            'jumlah' => $this->pesanan->total,
            'catatan_admin' => 'Buram',
        ]);

        $this->bayar()->assertSessionHas('success');

        $this->assertDatabaseCount('pembayaran', 2);
        $this->assertSame(StatusPembayaran::Menunggu, $this->pesanan->fresh()->pembayaranTerbaru->status);
        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $this->pesanan->fresh()->status);
    }

    // ---- bukti (rute terproteksi) --------------------------------------------------------------

    private function pembayaranDenganFile(): Pembayaran
    {
        $path = UploadedFile::fake()->image('b.jpg', 120, 80)->store('bukti-pembayaran', 'local');

        return Pembayaran::factory()->for($this->pesanan, 'pesanan')->create(['bukti' => $path, 'jumlah' => $this->pesanan->total]);
    }

    public function test_pemilik_dan_admin_bisa_melihat_bukti(): void
    {
        $bayar = $this->pembayaranDenganFile();

        $this->actingAs($this->a)->get(route('pembayaran.bukti', $bayar))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs(User::factory()->admin()->create())->get(route('pembayaran.bukti', $bayar))->assertOk();
    }

    public function test_orang_lain_tidak_bisa_membuka_bukti(): void
    {
        $bayar = $this->pembayaranDenganFile();

        $this->actingAs($this->b)->get(route('pembayaran.bukti', $bayar))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_masuk_saat_membuka_bukti(): void
    {
        $bayar = $this->pembayaranDenganFile();

        $this->get(route('pembayaran.bukti', $bayar))->assertRedirect(route('login'));
    }

    public function test_akun_yang_belum_diterima_tidak_bisa_membuka_bukti(): void
    {
        $bayar = $this->pembayaranDenganFile();

        $this->actingAs(User::factory()->menunggu()->create())->get(route('pembayaran.bukti', $bayar))->assertRedirect();
    }

    public function test_bukti_yang_filenya_hilang_atau_id_tidak_ada_menghasilkan_404(): void
    {
        $bayar = Pembayaran::factory()->for($this->pesanan, 'pesanan')->create(['bukti' => 'bukti-pembayaran/tidak-ada.jpg', 'jumlah' => 1]);

        $this->actingAs($this->a)->get(route('pembayaran.bukti', $bayar))->assertNotFound();
        $this->actingAs($this->a)->get('/pembayaran/99999/bukti')->assertNotFound();
    }

    public function test_detail_pesanan_menautkan_ke_bukti_lewat_rute_terproteksi(): void
    {
        $this->bayar();
        $bayar = Pembayaran::query()->sole();

        $this->actingAs($this->a)->get(route('pesanan.show', $this->pesanan))
            ->assertSee('Lihat bukti pembayaran')
            ->assertSee(route('pembayaran.bukti', $bayar), false)
            ->assertDontSee($bayar->bukti);
    }
}
