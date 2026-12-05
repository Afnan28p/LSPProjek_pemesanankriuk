<?php

namespace Tests\Feature;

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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pengujian lintas use case: satu skenario utuh dari pendaftaran sampai pesanan selesai dengan DUA aktor (pelanggan dan
 * admin) yang bergantian, dan pemeriksaan hak akses seluruh rute tanpa parameter. Test per fitur ada di berkas lain;
 * di sini yang dibuktikan adalah bahwa potongan-potongan itu tersambung.
 */
class AlurLengkapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    /** Berganti aktor di tengah skenario (sesi baru, seperti membuka browser lain). */
    private function sebagai(?User $user): static
    {
        Auth::logout();
        $this->flushSession();

        return $user ? $this->actingAs($user) : $this;
    }

    public function test_alur_lengkap_daftar_sampai_pesanan_selesai_dengan_pembayaran_ditolak_lalu_diunggah_ulang(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Kriyuk', 'email' => 'admin@kriuk.test']);
        $ayam = Menu::factory()->for(Kategori::factory()->create(['nama' => 'Ayam goreng']))->create(['nama' => 'Ayam Kriyuk', 'harga' => 28000]);
        $teh = Menu::factory()->for($ayam->kategori)->create(['nama' => 'Es Teh Manis', 'harga' => 10000]);

        // 1. PELANGGAN: daftar akun, lalu cek status pendaftaran (menunggu) dan belum bisa masuk.
        $this->post('/daftar', ['name' => 'Budi Santoso', 'email' => 'budi@kriuk.test', 'no_hp' => '081234567801', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect(route('status-pendaftaran'));
        $this->followingRedirects()->post('/status-pendaftaran', ['email' => 'budi@kriuk.test', 'no_hp' => '081234567801'])->assertSee('Menunggu verifikasi');
        $this->post('/masuk', ['email' => 'budi@kriuk.test', 'password' => 'rahasia123'])->assertSessionHasErrors('akun');
        $budi = User::where('email', 'budi@kriuk.test')->firstOrFail();
        $this->assertSame(StatusAkun::Menunggu, $budi->status_akun);

        // 2. ADMIN: masuk, melihat antrean akun, menerima pendaftaran.
        $this->sebagai(null)->post('/masuk', ['email' => 'admin@kriuk.test', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->get('/admin/akun')->assertSee('Budi Santoso');
        $this->post(route('admin.akun.terima', $budi))->assertSessionHas('success');
        $this->assertSame(StatusAkun::Diterima, $budi->fresh()->status_akun);
        $budi->refresh(); // objek di memori harus ikut berstatus diterima sebelum dipakai actingAs

        // 3. PELANGGAN: masuk, memilih menu, mengisi keranjang, checkout.
        $this->sebagai(null)->post('/masuk', ['email' => 'budi@kriuk.test', 'password' => 'rahasia123'])->assertRedirect(route('menu'));
        $this->get('/menu')->assertOk()->assertSee('Ayam Kriyuk');
        $this->postJson('/keranjang/tambah', ['menu_id' => $ayam->id, 'jumlah' => 2])->assertOk()->assertJsonPath('keranjang.total', 56000);
        $this->postJson('/keranjang/tambah', ['menu_id' => $teh->id])->assertOk()->assertJsonPath('keranjang.total', 66000);

        $this->get('/checkout')->assertOk()->assertSee('Rp 66.000');
        $token = session('checkout_token');
        $this->post('/checkout', ['tipe_layanan' => 'take_away', 'catatan' => 'Tanpa sambal', 'token' => $token])->assertSessionHas('success');

        $pesanan = Pesanan::query()->sole();
        $this->assertSame(StatusPesanan::MenungguVerifikasi, $pesanan->status);
        $this->assertSame(66000, $pesanan->total);
        $this->assertSame([], (array) session('keranjang', []), 'keranjang kosong setelah checkout');

        // 4. PELANGGAN melihat status pesanannya; ADMIN menerima pesanan.
        $this->get('/pesanan')->assertSee($pesanan->kode)->assertSee('Menunggu verifikasi');
        $this->sebagai($admin)->get('/admin/pesanan')->assertSee($pesanan->kode);
        $this->post(route('admin.pesanan.terima', $pesanan))->assertSessionHas('success');

        // 5. PELANGGAN: status berubah (endpoint polling), lalu membayar dengan bukti.
        $this->sebagai($budi)->getJson(route('pesanan.status', $pesanan))->assertJsonPath('status', 'menunggu_pembayaran');
        $this->get(route('pesanan.bayar', $pesanan))->assertOk()->assertSee('Rp 66.000');
        $bayar = fn () => ['metode' => 'transfer_bank', 'nama_pengirim' => 'Budi Santoso', 'jumlah' => '66.000', 'bukti' => UploadedFile::fake()->image('bukti.jpg')->size(200)];
        $this->post(route('pesanan.bayar.simpan', $pesanan), $bayar())->assertSessionHas('success');
        $this->assertSame(StatusPesanan::MenungguKonfirmasiPembayaran, $pesanan->fresh()->status);

        // 6. ADMIN memeriksa bukti lalu MENOLAK pembayaran; pelanggan diminta mengunggah ulang.
        $pertama = Pembayaran::query()->sole();
        $this->sebagai($admin)->get(route('pembayaran.bukti', $pertama))->assertOk();
        $this->get(route('admin.pembayaran.show', $pertama))->assertSee('Terima pembayaran');
        $this->post(route('admin.pembayaran.tolak', $pertama), ['catatan' => 'Foto buram, nominal tidak terbaca'])->assertSessionHas('success');
        $this->assertSame(StatusPesanan::MenungguPembayaran, $pesanan->fresh()->status);

        // 7. PELANGGAN melihat alasan, mengunggah ulang; ADMIN menerima pembayaran.
        $this->sebagai($budi)->get(route('pesanan.show', $pesanan))->assertSee('Unggah ulang bukti')->assertSee('Foto buram, nominal tidak terbaca');
        $this->get(route('pesanan.bayar', $pesanan))->assertSee('Pembayaran sebelumnya ditolak');
        $this->post(route('pesanan.bayar.simpan', $pesanan), $bayar())->assertSessionHas('success');
        $kedua = Pembayaran::query()->latest('id')->first();
        $this->sebagai($admin)->post(route('admin.pembayaran.terima', $kedua))->assertSessionHas('success');
        $this->assertSame(StatusPesanan::Diproses, $pesanan->fresh()->status);

        // 8. ADMIN menandai selesai; PELANGGAN melihat hasil akhir.
        $this->post(route('admin.pesanan.selesai', $pesanan))->assertSessionHas('success');
        $this->sebagai($budi)->get(route('pesanan.show', $pesanan))->assertSee('Selesai')->assertSee('Diterima');
        $this->get('/pesanan?tab=selesai')->assertSee($pesanan->kode);

        // Hasil akhir di database: dua pembayaran (ditolak lalu diterima), detail dengan snapshot, status selesai.
        $this->assertSame(StatusPesanan::Selesai, $pesanan->fresh()->status);
        $this->assertSame([StatusPembayaran::Ditolak, StatusPembayaran::Diterima], Pembayaran::query()->orderBy('id')->get()->pluck('status')->all());
        $this->assertSame([2, 1], $pesanan->detail()->orderBy('id')->pluck('jumlah')->all());
    }

    public function test_alur_pengumuman_dan_menu_admin_terlihat_oleh_pengunjung(): void
    {
        $admin = User::factory()->admin()->create();
        $kategori = Kategori::factory()->create(['nama' => 'Minuman']);

        // ADMIN menambah menu dan pengumuman terbit (dengan gambar).
        $this->actingAs($admin)->post(route('admin.menu.store'), [
            'kategori_id' => $kategori->id, 'nama' => 'Es Jeruk Segar', 'deskripsi' => 'Jeruk peras dengan es batu.', 'harga' => '12.000', 'tersedia' => '1', 'populer' => '1',
            'gambar' => UploadedFile::fake()->image('jeruk.jpg')->size(80),
        ])->assertSessionHas('success');
        $this->post(route('admin.pengumuman.store'), [
            'judul' => 'Menu baru Es Jeruk', 'ringkasan' => 'Es Jeruk Segar kini tersedia di semua gerai.', 'isi' => "Es Jeruk Segar hadir.\n\nHarga Rp 12.000.", 'aksi' => 'terbit',
            'video_url' => 'https://youtu.be/jNQXAC9IVRw', 'gambar' => UploadedFile::fake()->image('p.jpg')->size(80),
        ])->assertSessionHas('success');
        $pengumuman = Pengumuman::query()->sole();

        // PENGUNJUNG (tamu) melihat menu, beranda, daftar dan detail pengumuman.
        $this->sebagai(null)->get('/menu')->assertSee('Es Jeruk Segar')->assertSee('Rp 12.000');
        $this->get('/')->assertSee('Menu baru Es Jeruk');
        $this->get('/pengumuman')->assertSee('Menu baru Es Jeruk');
        $this->get(route('pengumuman.show', $pengumuman->slug))->assertOk()->assertSee('youtube-nocookie.com/embed/jNQXAC9IVRw', false)->assertSee('Harga Rp 12.000.');

        // ADMIN menandai menu habis, lalu menghapus pengumuman: pengunjung tidak lagi melihatnya.
        $menu = Menu::query()->sole();
        $this->sebagai($admin)->patchJson(route('admin.menu.toggle', $menu), ['tersedia' => false])->assertOk();
        $this->sebagai(null)->postJson('/keranjang/tambah', ['menu_id' => $menu->id])->assertStatus(422);

        $this->sebagai($admin)->delete(route('admin.pengumuman.destroy', $pengumuman))->assertSessionHas('success');
        $this->sebagai(null)->get(route('pengumuman.show', $pengumuman->slug))->assertNotFound();
        Storage::disk('public')->assertMissing($pengumuman->gambar);
    }

    public function test_alur_penolakan_akun_dan_pesanan_terlihat_oleh_pelanggan(): void
    {
        $admin = User::factory()->admin()->create();
        $ditolak = User::factory()->menunggu()->create(['email' => 'andi@kriuk.test', 'no_hp' => '081234567803', 'password' => 'rahasia123']);
        $budi = User::factory()->create();
        $pesanan = Pesanan::factory()->for($budi, 'user')->denganDetail()->create();

        $this->actingAs($admin)->post(route('admin.akun.tolak', $ditolak), ['alasan' => 'Nomor HP tidak dapat dihubungi.'])->assertSessionHas('success');
        $this->post(route('admin.pesanan.tolak', $pesanan), ['alasan' => 'Menu sedang habis hari ini.'])->assertSessionHas('success');

        $this->sebagai(null)->followingRedirects()->post('/status-pendaftaran', ['email' => 'andi@kriuk.test', 'no_hp' => '081234567803'])
            ->assertSee('Ditolak')->assertSee('Nomor HP tidak dapat dihubungi.');
        $this->post('/masuk', ['email' => 'andi@kriuk.test', 'password' => 'rahasia123'])->assertSessionHasErrors('akun');
        $this->assertGuest();

        $this->sebagai($budi)->get(route('pesanan.show', $pesanan))->assertSee('Ditolak')->assertSee('Menu sedang habis hari ini.');
        $this->get('/pesanan?tab=ditolak')->assertSee($pesanan->kode);
        $this->get(route('pesanan.bayar', $pesanan))->assertRedirect(route('pesanan.show', $pesanan));
    }

    // ---- matriks hak akses seluruh rute tanpa parameter ----------------------------------------

    /** @return array<string, array{string, string}> [kelompok, uri] untuk setiap rute GET tanpa parameter di grup admin dan pelanggan. */
    public static function rutePerKelompok(): array
    {
        return [
            'admin dashboard' => ['admin', '/admin'], 'admin menunggu' => ['admin', '/admin/menunggu'], 'admin akun' => ['admin', '/admin/akun'],
            'admin pesanan' => ['admin', '/admin/pesanan'], 'admin pembayaran' => ['admin', '/admin/pembayaran'], 'admin menu' => ['admin', '/admin/menu'],
            'admin menu baru' => ['admin', '/admin/menu/create'], 'admin pengumuman' => ['admin', '/admin/pengumuman'], 'admin pengumuman baru' => ['admin', '/admin/pengumuman/create'],
            'admin kesehatan' => ['admin', '/admin/kesehatan'],
            'pelanggan akun' => ['pelanggan', '/akun'], 'pelanggan checkout' => ['pelanggan', '/checkout'], 'pelanggan pesanan' => ['pelanggan', '/pesanan'],
        ];
    }

    #[DataProvider('rutePerKelompok')]
    public function test_matriks_hak_akses_tamu_pelanggan_dan_admin(string $kelompok, string $uri): void
    {
        // Tamu: selalu diminta masuk dulu.
        $this->get($uri)->assertRedirect(route('login'));

        $pelanggan = User::factory()->create();
        $admin = User::factory()->admin()->create();

        if ($kelompok === 'admin') {
            $this->actingAs($pelanggan)->get($uri)->assertForbidden();
            $this->actingAs($admin)->get($uri)->assertStatus(200);
        } else {
            $this->actingAs($admin)->get($uri)->assertForbidden();
            // Pelanggan: boleh membuka; /checkout dengan keranjang kosong dialihkan ke keranjang (bukan galat).
            $this->actingAs($pelanggan)->get($uri)->assertStatus($uri === '/checkout' ? 302 : 200);
        }
    }

    public function test_setiap_rute_admin_terdaftar_dilindungi_middleware_admin(): void
    {
        // Pemeriksaan struktural: tidak ada rute /admin/* yang lolos tanpa auth, akun.diterima, dan role:admin.
        $tanpaPerlindungan = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'admin'))
            ->filter(fn ($r) => array_diff(['auth', 'akun.diterima', 'role:admin'], $r->gatherMiddleware()) !== [])
            ->map(fn ($r) => $r->uri())
            ->all();

        $this->assertSame([], $tanpaPerlindungan, 'Rute admin tanpa perlindungan lengkap: '.implode(', ', $tanpaPerlindungan));
    }

    /**
     * Rute web pengubah data wajib di grup web (perlindungan CSRF). Rute API tidak memakai cookie sesi, sehingga
     * serangan CSRF tidak berlaku; sebagai gantinya wajib token Sanctum, kecuali tiga rute akun untuk tamu.
     */
    public function test_setiap_rute_pengubah_data_dilindungi_csrf_atau_token(): void
    {
        $tamuApi = ['api/auth/daftar', 'api/auth/status-pendaftaran', 'api/auth/masuk'];

        $tanpaPerlindungan = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => array_intersect($r->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== [])
            ->reject(fn ($r) => in_array('web', $r->gatherMiddleware(), true))
            ->reject(fn ($r) => in_array('auth:sanctum', $r->gatherMiddleware(), true) || in_array($r->uri(), $tamuApi, true))
            ->map(fn ($r) => $r->uri())
            ->all();

        $this->assertSame([], $tanpaPerlindungan, 'Rute pengubah data tanpa CSRF maupun token: '.implode(', ', $tanpaPerlindungan));
    }
}
