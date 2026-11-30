@php
    use Illuminate\Support\Js;

    $filter = fn (array $ganti = []) => array_filter(array_merge(['q' => $cari, 'kategori' => $idKategori, 'status' => $terhapus ? 'terhapus' : null], $ganti), fn ($v) => $v !== null && $v !== '');

    // Ekspresi Alpine untuk tombol. Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen.
    $hapusMenu = fn ($m) => 'hapusMenu = '.Js::from(['nama' => $m->nama, 'url' => route('admin.menu.destroy', array_merge(['menu' => $m], array_filter(['q' => $cari, 'kategori' => $idKategori]))) ])."; \$dispatch('modal-buka', 'hapus-menu')";
    $ubahKat = fn ($k) => 'kat = '.Js::from(['id' => $k->id, 'nama' => $k->nama, 'urutan' => $k->urutan, 'url' => route('admin.kategori.update', $k), 'ubah' => true])."; \$dispatch('modal-buka', 'form-kategori')";
    $hapusKat = fn ($k) => 'hapusKat = '.Js::from(['nama' => $k->nama, 'url' => route('admin.kategori.destroy', $k), 'jumlah' => $k->menu_semua])."; \$dispatch('modal-buka', 'hapus-kategori')";

    // Modal kategori dibuka ulang dengan isian lama bila validasi gagal.
    $katAwal = ['id' => 0, 'nama' => '', 'urutan' => 0, 'url' => route('admin.kategori.store'), 'ubah' => false];
    if ($kategoriGagal !== null) {
        $k = $kategoriGagal > 0 ? $kategori->firstWhere('id', $kategoriGagal) : null;
        $katAwal = ['id' => $kategoriGagal, 'nama' => old('nama', ''), 'urutan' => old('urutan', 0), 'url' => $k ? route('admin.kategori.update', $k) : route('admin.kategori.store'), 'ubah' => (bool) $k];
    }
@endphp

<x-layouts.admin title="Menu">
    <div x-data="{ hapusMenu: { nama: '', url: '' }, hapusKat: { nama: '', url: '', jumlah: 0 }, kat: {{ Js::from($katAwal) }} }"
         @if ($kategoriGagal !== null) x-init="$nextTick(() => $dispatch('modal-buka', 'form-kategori'))" @endif>

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-display text-3xl tracking-normal">Menu</h1>
                <p class="mt-1 text-sm text-muted-foreground">Kelola menu dan kategori. Tersedia dan populer bisa diubah langsung dari daftar.</p>
            </div>
            <x-button href="{{ route('admin.menu.create') }}" variant="brand"><x-icon name="plus" />Tambah menu</x-button>
        </div>

        <nav aria-label="Filter status menu" class="mt-6 flex flex-wrap gap-x-1 border-b border-line">
            @foreach ([[false, 'Aktif', $jumlahAktif], [true, 'Terhapus', $jumlahTerhapus]] as [$nilai, $label, $jumlah])
                <a href="{{ route('admin.menu.index', $filter(['status' => $nilai ? 'terhapus' : null])) }}" @if ($terhapus === $nilai) aria-current="page" @endif
                   class="-mb-px flex min-h-11 items-center gap-1.5 border-b-2 px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $terhapus === $nilai ? 'border-foreground font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground' }}">
                    {{ $label }}
                    <span class="rounded-md bg-muted px-1.5 font-mono text-xs text-foreground tabular-nums">{{ $jumlah }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.menu.index') }}" role="search" class="mt-4 grid gap-2 sm:grid-cols-[minmax(0,1fr)_14rem_auto] sm:items-end">
            @if ($terhapus)
                <input type="hidden" name="status" value="terhapus">
            @endif
            <div class="relative">
                <label for="cari" class="sr-only">Cari nama menu</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground" />
                <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari nama menu" class="pl-8" />
            </div>
            <div>
                <label for="kategori" class="sr-only">Kategori</label>
                <x-select id="kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected($idKategori === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex gap-2">
                <x-button type="submit" variant="outline">Terapkan</x-button>
                @if ($cari !== '' || $idKategori)
                    <x-button href="{{ route('admin.menu.index', array_filter(['status' => $terhapus ? 'terhapus' : null])) }}" variant="ghost">Hapus</x-button>
                @endif
            </div>
        </form>

        <div class="mt-4">
            @if ($menu->isEmpty())
                @if ($cari !== '' || $idKategori)
                    <x-empty-state title="Tidak ada menu yang cocok" description="Coba kata kunci atau kategori lain." icon="search-x" />
                @elseif ($terhapus)
                    <x-empty-state title="Tidak ada menu terhapus" description="Menu yang kamu hapus muncul di sini dan bisa dipulihkan." icon="trash-2" />
                @else
                    <x-empty-state title="Belum ada menu" description="Tambahkan menu pertama agar pelanggan bisa memesan." icon="utensils">
                        <x-button href="{{ route('admin.menu.create') }}" variant="brand">Tambah menu</x-button>
                    </x-empty-state>
                @endif
            @else
                <x-table caption="{{ $terhapus ? 'Daftar menu terhapus' : 'Daftar menu' }}">
                    <thead>
                        <tr>
                            <x-table.th>Menu</x-table.th>
                            <x-table.th class="max-md:hidden">Kategori</x-table.th>
                            <x-table.th numeric>Harga</x-table.th>
                            @unless ($terhapus)
                                <x-table.th>Tersedia</x-table.th>
                                <x-table.th>Populer</x-table.th>
                            @endunless
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($menu as $m)
                            <tr @unless ($terhapus) x-data="toggleMenu({{ Js::from(['url' => route('admin.menu.toggle', $m), 'tersedia' => $m->tersedia, 'populer' => $m->populer]) }})" @endunless>
                                <x-table.td>
                                    <div class="flex items-center gap-3">
                                        <div class="w-14 shrink-0 max-sm:hidden">
                                            @if ($m->gambar_url)
                                                <img src="{{ $m->gambar_url }}" alt="" loading="lazy" class="aspect-[4/3] w-full rounded-md border border-line object-cover">
                                            @else
                                                <x-image-placeholder :name="$m->nama" class="[&_span]:text-xs" />
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-medium break-words">{{ $m->nama }}</span>
                                            <span class="block text-xs text-muted-foreground md:hidden">{{ $m->kategori->nama }}</span>
                                        </div>
                                    </div>
                                </x-table.td>
                                <x-table.td class="max-md:hidden">{{ $m->kategori->nama }}</x-table.td>
                                <x-table.td numeric class="whitespace-nowrap">{{ rupiah($m->harga) }}</x-table.td>

                                @unless ($terhapus)
                                    @foreach (['tersedia' => ['Tersedia', 'Habis'], 'populer' => ['Populer', 'Biasa']] as $kolom => [$ya, $tidak])
                                        <x-table.td>
                                            <button type="button" role="switch" x-on:click="ubah('{{ $kolom }}')" x-bind:aria-checked="{{ $kolom }}.toString()" aria-checked="{{ $m->{$kolom} ? 'true' : 'false' }}"
                                                    x-bind:disabled="sibuk" aria-label="{{ $kolom === 'tersedia' ? 'Tersedia' : 'Populer' }}: {{ $m->nama }}"
                                                    class="group inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-full outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-60">
                                                {{-- Tampilan on/off hanya mengikuti aria-checked di tombol (diisi server, lalu diperbarui Alpine) lewat
                                                     varian group-aria-checked. Tidak memakai kelas kondisional dari server + x-bind:class sekaligus:
                                                     Alpine tidak bisa melepas kelas dari server, sehingga bulatan sempat tertahan di posisi "on". --}}
                                                <span class="relative inline-block h-5 w-9 shrink-0 rounded-full border border-control bg-muted transition-colors group-aria-checked:border-foreground group-aria-checked:bg-foreground">
                                                    <span class="absolute top-0.5 left-0.5 size-3.5 rounded-full bg-muted-foreground transition-transform group-aria-checked:translate-x-4 group-aria-checked:bg-background"></span>
                                                </span>
                                                <span class="text-xs text-muted-foreground max-lg:sr-only" x-text="{{ $kolom }} ? '{{ $ya }}' : '{{ $tidak }}'">{{ $m->{$kolom} ? $ya : $tidak }}</span>
                                            </button>
                                        </x-table.td>
                                    @endforeach
                                @endunless

                                <x-table.td>
                                    <div class="flex flex-col gap-1.5 md:flex-row md:flex-wrap">
                                        @if ($terhapus)
                                            <form method="POST" action="{{ route('admin.menu.pulihkan', ['menu' => $m->id] + array_filter(['q' => $cari, 'kategori' => $idKategori])) }}">
                                                @csrf
                                                <x-button type="submit" size="sm" variant="brand" aria-label="Pulihkan menu {{ $m->nama }}">Pulihkan</x-button>
                                            </form>
                                        @else
                                            <x-button size="sm" variant="outline" href="{{ route('admin.menu.edit', $m) }}" aria-label="Ubah menu {{ $m->nama }}">Ubah</x-button>
                                            <x-button size="sm" variant="destructive" :x-on:click="$hapusMenu($m)" aria-label="Hapus menu {{ $m->nama }}">Hapus</x-button>
                                        @endif
                                    </div>
                                </x-table.td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

                <div class="mt-4">{{ $menu->links() }}</div>
            @endif
        </div>

        {{-- Kategori: dikelola di halaman yang sama lewat modal. --}}
        <section id="kategori" aria-labelledby="judul-kategori" class="mt-12 scroll-mt-20">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="judul-kategori" class="text-xl font-semibold tracking-tight">Kategori</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Urutan menentukan posisi di katalog (angka kecil tampil lebih dulu). Kategori yang masih punya menu tidak bisa dihapus.</p>
                </div>
                <x-button variant="outline" x-on:click="kat = { id: 0, nama: '', urutan: 0, url: '{{ route('admin.kategori.store') }}', ubah: false }; $dispatch('modal-buka', 'form-kategori')"><x-icon name="plus" />Tambah kategori</x-button>
            </div>

            <div class="mt-4">
                @if ($kategori->isEmpty())
                    <x-empty-state title="Belum ada kategori" description="Tambahkan kategori sebelum menambah menu." icon="tags" />
                @else
                    <x-table caption="Daftar kategori">
                        <thead>
                            <tr>
                                <x-table.th>Kategori</x-table.th>
                                <x-table.th numeric>Urutan</x-table.th>
                                <x-table.th numeric>Menu</x-table.th>
                                <x-table.th>Aksi</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kategori as $k)
                                <tr>
                                    <x-table.td class="font-medium">{{ $k->nama }}</x-table.td>
                                    <x-table.td numeric>{{ $k->urutan }}</x-table.td>
                                    <x-table.td numeric>{{ $k->menu_count }}@if ($k->menu_semua > $k->menu_count) <span class="text-xs text-muted-foreground">(+{{ $k->menu_semua - $k->menu_count }} terhapus)</span>@endif</x-table.td>
                                    <x-table.td>
                                        <div class="flex flex-col gap-1.5 md:flex-row">
                                            <x-button size="sm" variant="outline" :x-on:click="$ubahKat($k)" aria-label="Ubah kategori {{ $k->nama }}">Ubah</x-button>
                                            <x-button size="sm" variant="destructive" :x-on:click="$hapusKat($k)" aria-label="Hapus kategori {{ $k->nama }}">Hapus</x-button>
                                        </div>
                                    </x-table.td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </div>
        </section>

        <x-modal name="hapus-menu" title="Hapus menu ini?">
            <p>Menu <strong class="break-words" x-text="'&quot;' + hapusMenu.nama + '&quot;'"></strong> akan dihapus dari katalog. Riwayat pesanan tetap aman, dan menu bisa dipulihkan dari tab Terhapus.</p>
            <form method="POST" x-bind:action="hapusMenu.url" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'hapus-menu')">Batal</x-button>
                <x-button type="submit" variant="destructive">Ya, hapus</x-button>
            </form>
        </x-modal>

        <x-modal name="form-kategori" title="Kategori">
            <form method="POST" x-bind:action="kat.url" class="grid gap-4" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="! kat.ubah">

                <x-field label="Nama kategori" name="nama" required>
                    <x-input name="nama" x-model="kat.nama" maxlength="60" required />
                </x-field>
                <x-field label="Urutan" name="urutan" hint="Angka kecil tampil lebih dulu di katalog.">
                    <x-input name="urutan" type="number" min="0" max="999" x-model="kat.urutan" class="w-28 font-mono tabular-nums" />
                </x-field>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button variant="outline" x-on:click="$dispatch('modal-tutup', 'form-kategori')">Batal</x-button>
                    <x-button type="submit" variant="brand" x-text="kat.ubah ? 'Simpan perubahan' : 'Tambah kategori'">Simpan</x-button>
                </div>
            </form>
        </x-modal>

        <x-modal name="hapus-kategori" title="Hapus kategori ini?">
            <p>Kategori <strong x-text="'&quot;' + hapusKat.nama + '&quot;'"></strong> akan dihapus.</p>
            <p class="mt-2 text-destructive-text" x-show="hapusKat.jumlah > 0" x-cloak>Kategori ini masih punya <span x-text="hapusKat.jumlah"></span> menu (termasuk yang sudah dihapus), jadi tidak bisa dihapus. Pindahkan menunya ke kategori lain dulu.</p>
            <form method="POST" x-bind:action="hapusKat.url" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'hapus-kategori')">Batal</x-button>
                <x-button type="submit" variant="destructive">Ya, hapus</x-button>
            </form>
        </x-modal>
    </div>
</x-layouts.admin>
