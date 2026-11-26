<?php

namespace Tests\Feature;

use App\Enums\StatusPesanan;
use App\Enums\TipeLayanan;
use App\Models\DetailPesanan;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;

    private Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pelanggan = User::factory()->create();
        $this->kategori = Kategori::factory()->create();
    }

    private function menu(string $nama, int $harga, array $atribut = []): Menu
    {
        return Menu::factory()->for($this->kategori)->create($atribut + ['nama' => $nama, 'harga' => $harga]);
    }

    /** Pelanggan login dengan keranjang berisi [menu => jumlah]. */
    private function denganKeranjang(array $isi, ?User $user = null): static
    {
        $keranjang = [];

        foreach ($isi as [$menu, $jumlah]) {
            $keranjang[$menu->id] = $jumlah;
        }

        return $this->actingAs($user ?? $this->pelanggan)->withSession(['keranjang' => $keranjang]);
    }

    /** Membuka halaman checkout (seperti pelanggan) dan mengambil token formulir dari session. */
    private function token(): string
    {
        $this->get(route('checkout'))->assertOk();

        return session('checkout_token');
    }

    /**
     * Di produksi tiap permintaan memakai objek Keranjang baru. Dalam satu test, beberapa permintaan berbagi
     * aplikasi yang sama, jadi objek lama (dengan hasil query lama) harus dibuang setelah database diubah.
     */
    private function permintaanBaru(): void
    {
        $this->app->forgetScopedInstances();
    }

    private function kirim(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('checkout.simpan'), $data + [
            'tipe_layanan' => 'dine_in',
            'catatan' => null,
            'token' => $this->token(),
        ]);
    }

    // ---- akses ---------------------------------------------------------------------------------

    public function test_tamu_tidak_bisa_membuka_checkout_dan_diarahkan_ke_masuk(): void
    {
        $this->get('/checkout')->assertRedirect(route('login'));
        $this->post('/checkout', ['tipe_layanan' => 'dine_in'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_setelah_masuk_tamu_kembali_ke_checkout(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);
        $this->withSession(['keranjang' => [$menu->id => 1]]);

        $this->get('/checkout')->assertRedirect(route('login'));

        $this->post(route('login.proses'), ['email' => $this->pelanggan->email, 'password' => 'password'])
            ->assertRedirect(route('checkout'));
    }

    public function test_tamu_tidak_bisa_membuat_pesanan_walau_keranjang_berisi(): void
    {
        $menu = $this->menu('Ayam Kriyuk', 28000);

        $this->withSession(['keranjang' => [$menu->id => 2], 'checkout_token' => 'abc'])
            ->post('/checkout', ['tipe_layanan' => 'dine_in', 'token' => 'abc'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_admin_tidak_boleh_checkout(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/checkout')->assertForbidden();
    }

    public function test_akun_yang_belum_diterima_tidak_boleh_checkout(): void
    {
        $this->actingAs(User::factory()->menunggu()->create())->get('/checkout')->assertRedirect();

        $this->assertDatabaseCount('pesanan', 0);
    }

    // ---- halaman checkout ----------------------------------------------------------------------

    public function test_halaman_checkout_menampilkan_tipe_layanan_catatan_dan_ringkasan(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);
        $teh = $this->menu('Es Teh Manis', 10000);

        $this->denganKeranjang([[$ayam, 2], [$teh, 1]])
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Makan di tempat')
            ->assertSee('Bawa pulang')
            ->assertSee('Tanpa sambal, ayam bagian paha', false)
            ->assertSee('Ayam Kriyuk')
            ->assertSee('Rp 56.000')
            ->assertSee('Rp 66.000')
            ->assertSee('name="token"', false);
    }

    public function test_keranjang_kosong_tidak_bisa_membuka_checkout(): void
    {
        $this->actingAs($this->pelanggan)
            ->get('/checkout')
            ->assertRedirect(route('keranjang'))
            ->assertSessionHas('info');
    }

    // ---- membuat pesanan -----------------------------------------------------------------------

    public function test_setelah_checkout_detail_pesanan_menampilkan_popup_sukses_bukan_toast_ganda(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])->kirim(['tipe_layanan' => 'take_away']);
        $pesanan = Pesanan::query()->sole();

        // Halaman tujuan redirect masih membawa flash: popup maskot tampil, dan flash itu tidak lagi diteruskan ke toast.
        $html = $this->actingAs($this->pelanggan)->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee('pesanan-terkirim', false)
            ->assertSee("Pesanan {$pesanan->kode} terkirim.")
            ->assertSee('Tunggu konfirmasi admin ya.')
            ->getContent();
        $this->assertStringNotContainsString('terkirim, menunggu konfirmasi admin.', $html);

        // Kunjungan berikutnya (flash sudah habis): tanpa popup.
        $this->get(route('pesanan.show', $pesanan))->assertOk()->assertDontSee('pesanan-terkirim', false);
    }


    public function test_checkout_membuat_pesanan_detail_snapshot_dan_mengosongkan_keranjang(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);
        $teh = $this->menu('Es Teh Manis', 10000);

        $respons = $this->denganKeranjang([[$ayam, 2], [$teh, 1]])
            ->kirim(['tipe_layanan' => 'take_away', 'catatan' => 'Tanpa sambal, ayam bagian paha']);

        $pesanan = Pesanan::query()->with('detail')->sole();

        $respons->assertRedirect(route('pesanan.show', $pesanan));
        $respons->assertSessionHas('success', "Pesanan {$pesanan->kode} terkirim, menunggu konfirmasi admin.");

        $this->assertMatchesRegularExpression('/^KRK-\d{6}-\d{4}$/', $pesanan->kode);
        $this->assertSame($this->pelanggan->id, $pesanan->user_id);
        $this->assertSame(StatusPesanan::MenungguVerifikasi, $pesanan->status);
        $this->assertSame(TipeLayanan::TakeAway, $pesanan->tipe_layanan);
        $this->assertSame('Tanpa sambal, ayam bagian paha', $pesanan->catatan);
        $this->assertSame(66000, $pesanan->total);

        $this->assertCount(2, $pesanan->detail);
        $baris = $pesanan->detail->firstWhere('menu_id', $ayam->id);
        $this->assertSame('Ayam Kriyuk', $baris->nama_menu);
        $this->assertSame(28000, $baris->harga);
        $this->assertSame(2, $baris->jumlah);
        $this->assertSame(56000, $baris->subtotal);

        // Keranjang kosong lagi.
        $this->assertSame([], (array) session('keranjang', []));
    }

    public function test_snapshot_tidak_berubah_ketika_menu_diedit_setelah_checkout(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])->kirim();

        $ayam->update(['nama' => 'Ayam Kriyuk Baru', 'harga' => 99000]);

        $detail = DetailPesanan::query()->sole();
        $this->assertSame('Ayam Kriyuk', $detail->nama_menu);
        $this->assertSame(28000, $detail->harga);
    }

    public function test_total_dihitung_dari_database_walau_request_dimanipulasi(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);
        $lain = User::factory()->create();

        $this->denganKeranjang([[$ayam, 2]])->kirim([
            'total' => 1,
            'harga' => 1,
            'status' => 'diproses',
            'user_id' => $lain->id,
            'kode' => 'KRK-000000-0001',
            'items' => [['menu_id' => $ayam->id, 'jumlah' => 99, 'harga' => 1]],
        ])->assertSessionHasNoErrors();

        $pesanan = Pesanan::query()->with('detail')->sole();

        $this->assertSame(56000, $pesanan->total);
        $this->assertSame(StatusPesanan::MenungguVerifikasi, $pesanan->status);
        $this->assertSame($this->pelanggan->id, $pesanan->user_id);
        $this->assertNotSame('KRK-000000-0001', $pesanan->kode);
        $this->assertSame(28000, $pesanan->detail->sole()->harga);
        $this->assertSame(2, $pesanan->detail->sole()->jumlah);
    }

    public function test_harga_yang_berubah_setelah_masuk_keranjang_memakai_harga_terbaru_dari_database(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 2]]);
        $token = $this->token();

        $ayam->update(['harga' => 30000]);
        $this->permintaanBaru();

        $this->post(route('checkout.simpan'), ['tipe_layanan' => 'dine_in', 'token' => $token]);

        $this->assertSame(60000, Pesanan::query()->sole()->total);
    }

    public function test_catatan_kosong_disimpan_sebagai_null(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])->kirim(['catatan' => '   ']);

        $this->assertNull(Pesanan::query()->sole()->catatan);
    }

    public function test_catatan_di_halaman_pesanan_di_escape(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])->kirim(['catatan' => '<script>alert(1)</script>']);

        $this->get(route('pesanan.show', Pesanan::query()->sole()))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    // ---- penolakan -----------------------------------------------------------------------------

    public function test_keranjang_kosong_tidak_bisa_membuat_pesanan(): void
    {
        $this->actingAs($this->pelanggan)->withSession(['checkout_token' => 'abc'])
            ->post('/checkout', ['tipe_layanan' => 'dine_in', 'token' => 'abc'])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error', 'Keranjangmu masih kosong.');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_menu_yang_habis_menolak_checkout_dan_tidak_membuat_pesanan(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);
        $sundae = $this->menu('Sundae Cokelat', 15000);

        $this->denganKeranjang([[$ayam, 1], [$sundae, 1]]);
        $token = $this->token();

        $sundae->update(['tersedia' => false]);
        $this->permintaanBaru();

        $this->post(route('checkout.simpan'), ['tipe_layanan' => 'dine_in', 'token' => $token])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'Sundae Cokelat sedang habis'));

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
    }

    public function test_menu_yang_dihapus_menolak_checkout(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]]);
        $token = $this->token();

        $ayam->delete();
        $this->permintaanBaru();

        $this->post(route('checkout.simpan'), ['tipe_layanan' => 'dine_in', 'token' => $token])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('pesanan', 0);
    }

    public function test_setelah_ditolak_pelanggan_bisa_checkout_lagi_dengan_menu_yang_masih_ada(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);
        $sundae = $this->menu('Sundae Cokelat', 15000);

        $this->denganKeranjang([[$ayam, 1], [$sundae, 1]]);
        $token = $this->token();
        $sundae->update(['tersedia' => false]);
        $this->permintaanBaru();

        $this->post(route('checkout.simpan'), ['tipe_layanan' => 'dine_in', 'token' => $token]);
        $this->permintaanBaru();

        // Menu habis sudah dikeluarkan dari keranjang; sisanya bisa dikirim dengan token baru.
        $this->kirim()->assertSessionHas('success');

        $this->assertSame(28000, Pesanan::query()->sole()->total);
    }

    public function test_tipe_layanan_tidak_valid_ditolak_dan_keranjang_tidak_berubah(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])
            ->kirim(['tipe_layanan' => 'antar_ke_rumah'])
            ->assertSessionHasErrors('tipe_layanan');

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertSame([$ayam->id => 1], session('keranjang'));
    }

    public function test_tipe_layanan_wajib_diisi(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])
            ->kirim(['tipe_layanan' => ''])
            ->assertSessionHasErrors('tipe_layanan');
    }

    public function test_catatan_lebih_dari_255_karakter_ditolak(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]])
            ->kirim(['catatan' => str_repeat('a', 256)])
            ->assertSessionHasErrors('catatan');

        $this->assertDatabaseCount('pesanan', 0);

        $this->kirim(['catatan' => str_repeat('a', 255)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_kegagalan_di_tengah_transaksi_tidak_meninggalkan_pesanan_setengah_jadi(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        DetailPesanan::creating(fn () => throw new RuntimeException('gagal menyimpan detail'));

        try {
            $this->denganKeranjang([[$ayam, 1]])->kirim()->assertStatus(500);
        } finally {
            DetailPesanan::flushEventListeners();
        }

        $this->assertDatabaseCount('pesanan', 0);
        $this->assertDatabaseCount('detail_pesanan', 0);
        // Keranjang tidak ikut hilang, jadi pelanggan bisa mencoba lagi.
        $this->assertSame([$ayam->id => 1], session('keranjang'));
    }

    // ---- double submit -------------------------------------------------------------------------

    public function test_kirim_dua_kali_dengan_token_yang_sama_hanya_membuat_satu_pesanan(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]]);
        $token = $this->token();
        $data = ['tipe_layanan' => 'dine_in', 'token' => $token];

        $this->post(route('checkout.simpan'), $data)->assertSessionHas('success');
        $kedua = $this->post(route('checkout.simpan'), $data);

        $kedua->assertSessionMissing('success');
        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_dua_permintaan_bersamaan_yang_membaca_session_lama_tetap_satu_pesanan(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $sesi = ['keranjang' => [$ayam->id => 1], 'checkout_token' => 'token-rahasia'];
        $data = ['tipe_layanan' => 'dine_in', 'token' => 'token-rahasia'];

        // Setiap permintaan membawa salinan session yang sama persis, seolah keduanya dibaca sebelum salah satunya sempat menulis.
        $this->actingAs($this->pelanggan)->withSession($sesi)->post(route('checkout.simpan'), $data)->assertSessionHas('success');
        $this->actingAs($this->pelanggan)->withSession($sesi)->post(route('checkout.simpan'), $data)->assertSessionMissing('success');

        $this->assertDatabaseCount('pesanan', 1);
    }

    public function test_token_salah_atau_hilang_ditolak(): void
    {
        $ayam = $this->menu('Ayam Kriyuk', 28000);

        $this->denganKeranjang([[$ayam, 1]]);
        $this->token();

        $this->post(route('checkout.simpan'), ['tipe_layanan' => 'dine_in', 'token' => 'tebakan'])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('warning');

        $this->post(route('checkout.simpan'), ['tipe_layanan' => 'dine_in'])->assertSessionHasErrors('token');

        $this->assertDatabaseCount('pesanan', 0);
    }

    // ---- halaman pesanan sementara -------------------------------------------------------------

    public function test_hanya_pemilik_yang_bisa_membuka_halaman_pesanannya(): void
    {
        $pesanan = Pesanan::factory()->for($this->pelanggan)->denganDetail()->create();

        $this->actingAs($this->pelanggan)->get(route('pesanan.show', $pesanan))
            ->assertOk()
            ->assertSee($pesanan->kode)
            ->assertSee('Menunggu verifikasi');

        // Admin melihat pesanan lewat halaman admin (Langkah 26 dan seterusnya); rute pelanggan ini khusus pelanggan.
        $this->actingAs(User::factory()->admin()->create())->get(route('pesanan.show', $pesanan))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('pesanan.show', $pesanan))->assertForbidden();
    }

    public function test_tamu_tidak_bisa_membuka_halaman_pesanan(): void
    {
        $pesanan = Pesanan::factory()->denganDetail()->create();

        $this->get(route('pesanan.show', $pesanan))->assertRedirect(route('login'));
    }

    public function test_kode_pesanan_yang_tidak_ada_menghasilkan_404(): void
    {
        $this->actingAs($this->pelanggan)->get('/pesanan/KRK-000000-9999')->assertNotFound();
    }
}
