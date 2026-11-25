@php
    $ubah = $menu->exists;
    $judulHalaman = $ubah ? 'Ubah menu' : 'Tambah menu';
    $url = $ubah ? route('admin.menu.update', $menu) : route('admin.menu.store');
@endphp

<x-layouts.admin :title="$judulHalaman">
    <p class="text-sm"><a href="{{ route('admin.menu.index') }}" class="link-underline text-muted-foreground hover:text-foreground">Semua menu</a></p>
    <h1 class="mt-3 text-2xl font-semibold tracking-tight">{{ $judulHalaman }}</h1>

    <form method="POST" action="{{ $url }}" enctype="multipart/form-data" novalidate class="mt-6 grid max-w-3xl gap-6"
          x-data="{ mengirim: false }"
          x-on:submit="if (mengirim) { $event.preventDefault() } else { mengirim = true }"
          x-on:pageshow.window="mengirim = false">
        @csrf
        <x-ringkasan-galat />
        @if ($ubah)
            @method('PUT')
        @endif

        <x-field label="Nama menu" name="nama" required>
            <x-input name="nama" value="{{ $menu->nama }}" maxlength="100" required />
        </x-field>

        <x-field label="Kategori" name="kategori_id" required>
            <x-select name="kategori_id" required>
                <option value="">Pilih kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id }}" @selected((string) old('kategori_id', $menu->kategori_id) === (string) $k->id)>{{ $k->nama }}</option>
                @endforeach
            </x-select>
        </x-field>

        <x-field label="Deskripsi" name="deskripsi" hint="Tampil di kartu dan detail menu (maksimal 500 karakter)." required>
            <x-textarea name="deskripsi" rows="3" maxlength="500" required>{{ $menu->deskripsi }}</x-textarea>
        </x-field>

        {{-- Harga: input angka dengan pratinjau format rupiah. Server membaca angkanya saja (boleh 28000 atau 28.000). --}}
        <div x-data="pratinjauHarga({{ \Illuminate\Support\Js::from((string) old('harga', $menu->harga)) }})">
            <x-field label="Harga (Rp)" name="harga" hint="Angka rupiah tanpa desimal, minimal 500 dan maksimal 1.000.000." required>
                <div class="flex items-center gap-3">
                    <x-input name="harga" inputmode="numeric" autocomplete="off" x-model="harga" required class="max-w-48 font-mono tabular-nums" />
                    <p class="font-mono text-sm text-muted-foreground tabular-nums" aria-live="polite">Tampil: <span class="font-medium text-foreground" x-text="format"></span></p>
                </div>
            </x-field>
        </div>

        {{-- Gambar --}}
        <div class="grid gap-3">
            @if ($menu->gambar_url)
                <div class="flex items-center gap-3 rounded-xl border border-border p-3">
                    <img src="{{ $menu->gambar_url }}" alt="Gambar saat ini" class="h-20 w-28 shrink-0 rounded-lg border border-line object-cover">
                    <div class="min-w-0 text-sm">
                        <p class="font-medium">Gambar saat ini</p>
                        <x-checkbox name="hapus_gambar" class="mt-1">Hapus gambar ini</x-checkbox>
                    </div>
                </div>
            @endif

            <x-field :label="$menu->gambar_url ? 'Ganti gambar (opsional)' : 'Gambar (opsional)'" name="gambar" hint="Foto menu rasio 4:3 paling pas. JPG, PNG, atau WebP, maksimal 2 MB. Tanpa gambar, kartu menampilkan placeholder.">
                <x-file-input name="gambar" petunjuk="Pilih foto menu" alt="Pratinjau foto menu" />
            </x-field>
        </div>

        <fieldset class="grid gap-3 rounded-xl border border-border p-4">
            <legend class="px-1 text-sm font-medium">Status</legend>
            <x-checkbox name="tersedia" :checked="(bool) $menu->tersedia">Tersedia untuk dipesan (hilangkan centang bila sedang habis)</x-checkbox>
            <x-checkbox name="populer" :checked="(bool) $menu->populer">Tandai sebagai menu populer (tampil di beranda)</x-checkbox>
        </fieldset>

        <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
            <x-button href="{{ route('admin.menu.index') }}" variant="outline">Batal</x-button>
            <x-button type="submit" variant="brand" x-bind:disabled="mengirim" x-bind:aria-busy="mengirim">
                <span x-show="! mengirim">{{ $ubah ? 'Simpan perubahan' : 'Simpan menu' }}</span>
                <span x-show="mengirim" x-cloak>Menyimpan...</span>
            </x-button>
        </div>
    </form>
</x-layouts.admin>
