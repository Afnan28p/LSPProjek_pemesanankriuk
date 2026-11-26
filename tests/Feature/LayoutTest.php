<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_memakai_layout_publik(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ayam kriyuk, panas dari dapur.')
            ->assertSee('Navigasi utama', false)
            ->assertSee('Navigasi bawah', false)
            ->assertSee('Keranjang belanja, 0 item', false);
    }

    public function test_pesan_flash_session_tampil_sebagai_toast(): void
    {
        $this->withSession(['success' => 'Menu berhasil disimpan.', 'error' => 'Gagal menghapus.'])
            ->get('/')
            ->assertOk()
            ->assertSee('Menu berhasil disimpan.')
            ->assertSee('Gagal menghapus.');
    }

    public function test_halaman_uji_desain_hanya_ada_di_lingkungan_local(): void
    {
        // Lingkungan tes bukan "local", jadi route /_desain tidak didaftarkan.
        foreach (['/_desain', '/_desain/admin', '/_desain/auth', '/_uji-error'] as $url) {
            $this->get($url)->assertNotFound();
        }

        // Tidak ada satu pun rute berawalan underscore (rute khusus pengembangan) di luar lingkungan local.
        $rute = collect(\Illuminate\Support\Facades\Route::getRoutes()->getRoutes())->map->uri()->filter(fn ($uri) => str_starts_with($uri, '_'));
        $this->assertSame([], $rute->values()->all());
    }

    public function test_modal_konfirmasi_dengan_action_menyertakan_csrf_dan_method_spoofing(): void
    {
        $this->withSession([]);

        $html = Blade::render('<x-modal name="hapus" confirm tone="destructive" title="Hapus?" action="/menu/1" method="DELETE" confirm-label="Ya, hapus" />');

        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="_method" value="DELETE"', $html);
        $this->assertStringContainsString('aria-labelledby="modal-hapus-judul"', $html);
        $this->assertStringContainsString('Ya, hapus', $html);
    }

    public function test_steps_menandai_langkah_aktif_untuk_pembaca_layar(): void
    {
        $html = Blade::render('<x-steps :items="$items" />', ['items' => [
            ['judul' => 'Dikirim', 'status' => 'selesai'],
            ['judul' => 'Diperiksa', 'status' => 'aktif'],
            ['judul' => 'Selesai', 'status' => 'belum'],
        ]]);

        $this->assertSame(1, substr_count($html, 'aria-current="step"'));
        $this->assertStringContainsString('(sedang berjalan)', $html);
    }

    public function test_tombol_ikon_tanpa_aria_label_ditolak_saat_debug(): void
    {
        config(['app.debug' => true]);

        $this->expectException(ViewException::class);

        Blade::render('<x-button size="icon"><x-icon name="flame" /></x-button>');
    }
}
