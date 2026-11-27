@props(['pengumuman', 'muat' => 'lazy'])

{{-- Gambar promo/pengumuman 16:9 (object-cover). Pengganti: area kuning berikon megaphone, dipakai bila pengumuman tidak
     punya gambar ATAU berkasnya gagal dimuat di browser (x-on:error). data-zoom: membesar saat kartu di-hover (kartu-angkat). --}}
<div x-data="{ gagal: false }" {{ $attributes->merge(['class' => 'relative aspect-video overflow-hidden bg-kuning']) }}>
    @if ($pengumuman->gambar_url)
        <img src="{{ $pengumuman->gambar_url }}" alt="{{ $pengumuman->judul }}" loading="{{ $muat }}" decoding="async" width="1376" height="768"
             x-show="! gagal" x-on:error="gagal = true" data-zoom class="size-full object-cover">
    @endif
    <div role="img" aria-label="Foto {{ $pengumuman->judul }} belum tersedia" data-zoom
         @if ($pengumuman->gambar_url) x-show="gagal" x-cloak @endif
         class="flex size-full items-center justify-center text-kuning-foreground">
        <x-icon name="megaphone" class="size-14" />
    </div>
</div>
