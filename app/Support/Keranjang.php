<?php

namespace App\Support;

use App\Models\Menu;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja berbasis session.
 *
 * Yang disimpan di session HANYA pasangan [id menu => jumlah]. Nama, harga, dan ketersediaan selalu dibaca ulang
 * dari database setiap kali dibutuhkan, jadi harga atau status menu yang berubah (atau data session yang
 * dimanipulasi) tidak pernah menghasilkan total yang salah. Menu yang sudah habis atau dihapus otomatis
 * dikeluarkan dari keranjang, dan pesannya tersedia lewat pesan().
 */
class Keranjang
{
    public const MAKS_PER_MENU = 20;

    private const KUNCI = 'keranjang';

    /** Hasil pembacaan database untuk permintaan ini; dikosongkan setiap kali isi keranjang berubah. */
    private ?Collection $baris = null;

    /** @var array<int, string> Pesan tentang menu yang dikeluarkan otomatis pada permintaan ini. */
    private array $pesan = [];

    public function __construct(private readonly Session $session) {}

    /**
     * Menambah $jumlah porsi. Menu harus ada dan tersedia, dan total per menu tidak boleh melewati batas.
     *
     * @throws KeranjangException
     */
    public function tambah(int $menuId, int $jumlah = 1): void
    {
        if ($jumlah < 1) {
            throw new KeranjangException('Jumlah minimal 1.');
        }

        $menu = $this->menuTersedia($menuId);
        $baru = ($this->isi()[$menuId] ?? 0) + $jumlah;

        if ($baru > self::MAKS_PER_MENU) {
            throw new KeranjangException('Maksimal '.self::MAKS_PER_MENU." porsi untuk {$menu->nama}.");
        }

        $this->simpan($menuId, $baru);
    }

    /**
     * Mengatur jumlah menu yang sudah ada di keranjang (1 sampai MAKS_PER_MENU).
     *
     * @throws KeranjangException
     */
    public function ubah(int $menuId, int $jumlah): void
    {
        if ($jumlah < 1 || $jumlah > self::MAKS_PER_MENU) {
            throw new KeranjangException('Jumlah harus antara 1 dan '.self::MAKS_PER_MENU.'.');
        }

        if (! array_key_exists($menuId, $this->isi())) {
            throw new KeranjangException('Menu ini tidak ada di keranjangmu.');
        }

        $this->menuTersedia($menuId, hapusBilaGagal: true);

        $this->simpan($menuId, $jumlah);
    }

    public function hapus(int $menuId): void
    {
        $isi = $this->isi();
        unset($isi[$menuId]);

        $this->session->put(self::KUNCI, $isi);
        $this->baris = null;
    }

    public function kosongkan(): void
    {
        $this->session->forget(self::KUNCI);
        $this->baris = null;
    }

    /**
     * Isi keranjang yang sudah divalidasi terhadap database. Menu yang habis atau terhapus dikeluarkan
     * (dari hasil dan dari session) dan dicatat di pesan().
     *
     * @return Collection<int, BarisKeranjang>
     */
    public function items(): Collection
    {
        if ($this->baris !== null) {
            return $this->baris;
        }

        $isi = $this->isi();

        if ($isi === []) {
            return $this->baris = collect();
        }

        // Satu query untuk semua menu di keranjang. Menu yang di-soft-delete tidak ikut terambil.
        $menu = Menu::query()->whereIn('id', array_keys($isi))->get()->keyBy('id');

        $sah = [];
        $baris = collect();

        foreach ($isi as $id => $jumlah) {
            $item = $menu->get($id);

            if ($item === null) {
                $this->pesan[] = 'Satu menu sudah tidak tersedia dan dikeluarkan dari keranjang.';

                continue;
            }

            if (! $item->tersedia) {
                $this->pesan[] = "{$item->nama} sedang habis dan dikeluarkan dari keranjang.";

                continue;
            }

            // Jumlah di luar batas (data session diubah) dikembalikan ke batas yang sah.
            $jumlah = max(1, min(self::MAKS_PER_MENU, (int) $jumlah));

            $sah[$id] = $jumlah;
            $baris->push(new BarisKeranjang($item, $jumlah));
        }

        if ($sah !== $isi) {
            $this->session->put(self::KUNCI, $sah);
        }

        return $this->baris = $baris;
    }

    /** Total porsi (bukan jumlah jenis menu). Dipakai untuk badge keranjang di header. */
    public function jumlahItem(): int
    {
        return $this->items()->sum(fn (BarisKeranjang $b) => $b->jumlah);
    }

    /** Total harga (rupiah), dihitung dari harga menu di database saat ini. */
    public function total(): int
    {
        return $this->items()->sum(fn (BarisKeranjang $b) => $b->subtotal());
    }

    public function kosong(): bool
    {
        return $this->items()->isEmpty();
    }

    /** @return array<int, string> */
    public function pesan(): array
    {
        $this->items();

        return array_values(array_unique($this->pesan));
    }

    /** Bentuk yang dikirim ke browser (JSON) dan dipakai Alpine untuk menampilkan keranjang. */
    public function ringkasan(): array
    {
        $items = $this->items();

        return [
            'jumlah' => $this->jumlahItem(),
            'total' => $this->total(),
            'totalFormat' => rupiah($this->total()),
            'items' => $items->map(fn (BarisKeranjang $b) => [
                'id' => $b->menu->id,
                'nama' => $b->menu->nama,
                'harga' => $b->menu->harga,
                'hargaFormat' => rupiah($b->menu->harga),
                'jumlah' => $b->jumlah,
                'subtotal' => $b->subtotal(),
                'subtotalFormat' => rupiah($b->subtotal()),
                'gambar' => $b->menu->gambar_url,
            ])->values()->all(),
            'pesan' => $this->pesan(),
        ];
    }

    /** @return array<int, int> */
    private function isi(): array
    {
        $isi = [];

        foreach ((array) $this->session->get(self::KUNCI, []) as $id => $jumlah) {
            $isi[(int) $id] = (int) $jumlah;
        }

        return $isi;
    }

    private function simpan(int $menuId, int $jumlah): void
    {
        $isi = $this->isi();
        $isi[$menuId] = $jumlah;

        $this->session->put(self::KUNCI, $isi);
        $this->baris = null;
    }

    /** @throws KeranjangException bila menu tidak ada, sudah dihapus, atau sedang habis */
    private function menuTersedia(int $menuId, bool $hapusBilaGagal = false): Menu
    {
        $menu = Menu::query()->find($menuId);

        if ($menu === null || ! $menu->tersedia) {
            if ($hapusBilaGagal) {
                $this->hapus($menuId);
            }

            throw new KeranjangException($menu === null
                ? 'Menu ini sudah tidak tersedia.'
                : "{$menu->nama} sedang habis.");
        }

        return $menu;
    }
}
