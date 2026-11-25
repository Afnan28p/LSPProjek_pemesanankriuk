@props([
    'name',
    'id' => null,
    'accept' => 'image/jpeg,image/png,image/webp',
    'maksMb' => 2,
    'jenis' => ['image/jpeg', 'image/png', 'image/webp'],
    'petunjuk' => 'Pilih atau seret gambar ke sini',
    'keterangan' => 'JPG, PNG, atau WebP',
    'video' => false,
    'alt' => 'Pratinjau bukti pembayaran',
    'pesanJenis' => 'File harus berupa gambar JPG, PNG, atau WebP.',
])

@aware(['hint' => null])

@php
    $aria = field_aria($name, $id, filled($hint), $errors ?? null);
    $id = $aria['id'];

    // Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen/tag yang berisi ekspresi panjang.
    $konfigurasi = \Illuminate\Support\Js::from(['maksByte' => $maksMb * 1024 * 1024, 'jenis' => $jenis, 'pesanJenis' => $pesanJenis]);
@endphp

{{-- Input file dengan pratinjau. Elemen <input type=file> asli disembunyikan secara visual (sr-only) tetapi tetap
     bisa difokus dan dibuka dengan keyboard; fokusnya ditampilkan sebagai cincin di kotak. Dipakai di dalam <x-field>. --}}
<div x-data="inputBerkas({{ $konfigurasi }})" class="grid gap-2">
    <label for="{{ $id }}"
           class="relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-control p-6 text-center transition-colors hover:bg-muted/50 has-focus-visible:ring-2 has-focus-visible:ring-ring has-aria-invalid:border-destructive"
           x-show="! url">
        <x-icon name="upload" class="size-5 text-muted-foreground" />
        <span class="text-sm font-medium">{{ $petunjuk }}</span>
        <span class="text-xs text-muted-foreground">{{ $keterangan }}, maksimal {{ $maksMb }} MB</span>

        {{-- Input ada di dalam label agar has-focus-visible dan has-aria-invalid di label bekerja. Saat pratinjau tampil,
             label disembunyikan tetapi input tetap ada di form, jadi file tetap terkirim. --}}
        <input type="file" name="{{ $name }}" accept="{{ $accept }}" x-ref="input" x-on:change="pilih($event)"
               {{ $attributes->merge($aria + ['class' => 'sr-only']) }}>
    </label>

    <div x-show="url" x-cloak class="flex items-center gap-3 rounded-xl border border-border p-3">
        @if ($video)
            <video x-bind:src="url" controls muted preload="metadata" class="h-20 w-32 shrink-0 rounded-lg border border-line bg-black object-cover"></video>
        @else
            <img x-bind:src="url" alt="{{ $alt }}" class="size-20 shrink-0 rounded-lg border border-line object-cover">
        @endif
        <div class="min-w-0 flex-1 text-sm">
            <p class="font-medium break-all" x-text="nama"></p>
            <p class="font-mono text-xs text-muted-foreground tabular-nums" x-text="ukuran"></p>
        </div>
        <x-button type="button" size="sm" variant="outline" x-on:click="bersihkan()">Ganti</x-button>
    </div>

    {{-- Galat dari pemeriksaan di browser (sebelum dikirim). Galat dari server tampil lewat <x-field>. --}}
    <p x-show="galat" x-cloak x-text="galat" role="alert" class="text-sm text-destructive-text"></p>
</div>
