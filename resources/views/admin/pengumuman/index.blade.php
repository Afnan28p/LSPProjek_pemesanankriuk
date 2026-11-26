@php
    use Illuminate\Support\Js;

    // Ekspresi Alpine untuk tombol Hapus. Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen.
    $pilih = fn ($p) => 'hapus = '.Js::from(['judul' => $p->judul, 'url' => route('admin.pengumuman.destroy', $p)])."; \$dispatch('modal-buka', 'hapus-pengumuman')";
@endphp

<x-layouts.admin title="Pengumuman">
    <div x-data="{ hapus: { judul: '', url: '' } }">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl tracking-normal">Pengumuman</h1>
                <p class="mt-1 text-sm text-muted-foreground">Tambah, ubah, atau hapus pengumuman. Hanya yang berstatus Terbit tampil untuk pengunjung.</p>
            </div>
            <x-button href="{{ route('admin.pengumuman.create') }}" variant="brand"><x-icon name="plus" />Tambah pengumuman</x-button>
        </div>

        <form method="GET" action="{{ route('admin.pengumuman.index') }}" role="search" class="mt-6 flex max-w-md gap-2">
            <div class="relative flex-1">
                <label for="cari" class="sr-only">Cari judul</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground" />
                <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari judul pengumuman" class="pl-8" />
            </div>
            <x-button type="submit" variant="outline">Cari</x-button>
            @if ($cari !== '')
                <x-button href="{{ route('admin.pengumuman.index') }}" variant="ghost">Hapus</x-button>
            @endif
        </form>

        <div class="mt-4">
            @if ($pengumuman->isEmpty())
                @if ($cari !== '')
                    <x-empty-state title="Tidak ada pengumuman yang cocok" description="Tidak ada judul yang mengandung &quot;{{ $cari }}&quot;." icon="search-x" />
                @else
                    <x-empty-state title="Belum ada pengumuman" description="Tambahkan pengumuman pertama untuk pelanggan." icon="megaphone">
                        <x-button href="{{ route('admin.pengumuman.create') }}" variant="brand">Tambah pengumuman</x-button>
                    </x-empty-state>
                @endif
            @else
                <x-table caption="Daftar pengumuman">
                    <thead>
                        <tr>
                            <x-table.th>Pengumuman</x-table.th>
                            <x-table.th class="max-md:hidden">Status</x-table.th>
                            <x-table.th class="max-md:hidden">Media</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengumuman as $p)
                            @php
                                $terbit = $p->diterbitkan_pada !== null && ! $p->diterbitkan_pada->isFuture();
                                $label = $p->diterbitkan_pada === null ? 'Draf' : ($terbit ? 'Terbit' : 'Terjadwal');
                                $nada = $p->diterbitkan_pada === null ? 'neutral' : ($terbit ? 'success' : 'info');
                            @endphp
                            <tr>
                                <x-table.td>
                                    <span class="font-medium break-words">{{ $p->judul }}</span>
                                    <span class="mt-0.5 block text-xs text-muted-foreground">{{ $p->diterbitkan_pada ? $p->diterbitkan_pada->translatedFormat('d M Y, H.i').' WIB' : 'Dibuat '.$p->created_at->translatedFormat('d M Y') }}</span>
                                    <span class="mt-1 block md:hidden"><x-badge :tone="$nada">{{ $label }}</x-badge></span>
                                </x-table.td>
                                <x-table.td class="max-md:hidden"><x-badge :tone="$nada">{{ $label }}</x-badge></x-table.td>
                                <x-table.td class="text-xs text-muted-foreground max-md:hidden">
                                    {{ $p->gambar ? 'Gambar' : '' }}{{ $p->gambar && ($p->video || $p->video_url) ? ', ' : '' }}{{ $p->video ? 'Video' : ($p->video_url ? 'YouTube' : '') }}{{ ! $p->gambar && ! $p->video && ! $p->video_url ? '-' : '' }}
                                </x-table.td>
                                <x-table.td>
                                    <div class="flex flex-col gap-1.5 md:flex-row md:flex-wrap">
                                        <x-button size="sm" variant="outline" href="{{ route('admin.pengumuman.edit', $p) }}" aria-label="Ubah pengumuman {{ $p->judul }}">Ubah</x-button>
                                        <x-button size="sm" variant="destructive" :x-on:click="$pilih($p)" aria-label="Hapus pengumuman {{ $p->judul }}">Hapus</x-button>
                                        @if ($terbit)
                                            <x-button size="sm" variant="ghost" href="{{ route('pengumuman.show', $p->slug) }}" target="_blank" rel="noopener" aria-label="Lihat pengumuman {{ $p->judul }} di halaman publik">Lihat</x-button>
                                        @endif
                                    </div>
                                </x-table.td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

                <div class="mt-4">{{ $pengumuman->links() }}</div>
            @endif
        </div>

        {{-- Satu modal hapus dipakai bersama; judul yang dipilih disimpan di state Alpine (hapus). --}}
        <x-modal name="hapus-pengumuman" title="Hapus pengumuman ini?">
            <p>Pengumuman <strong class="break-words" x-text="'&quot;' + hapus.judul + '&quot;'"></strong> beserta gambar dan videonya akan dihapus permanen dan tidak bisa dikembalikan.</p>

            <form method="POST" x-bind:action="hapus.url" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'hapus-pengumuman')">Batal</x-button>
                <x-button type="submit" variant="destructive">Ya, hapus</x-button>
            </form>
        </x-modal>
    </div>
</x-layouts.admin>
