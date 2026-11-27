@props(['pengumuman', 'judul' => 'h3'])

{{-- Kartu promo/pengumuman (beranda "Promo menarik" dan halaman "Lihat semua promo"). Seluruh kartu bisa diklik lewat
     ::after pada tautan judul; gambar membesar halus saat hover dan tidak keluar dari sudut kartu (overflow-hidden). --}}
<article {{ $attributes->merge(['class' => 'kartu-angkat group relative flex h-full flex-col overflow-hidden rounded-2xl border border-border bg-card text-card-foreground has-focus-visible:ring-2 has-focus-visible:ring-ring']) }}>
    <x-gambar-promo :pengumuman="$pengumuman" />
    <div class="flex flex-1 flex-col p-4">
        <{{ $judul }} class="text-lg leading-snug font-bold break-words">
            <a href="{{ route('pengumuman.show', $pengumuman->slug) }}" class="outline-none after:absolute after:inset-0 hover:underline">{{ $pengumuman->judul }}</a>
        </{{ $judul }}>
        <p class="mt-1 line-clamp-2 text-sm text-muted-foreground">{{ $pengumuman->ringkasan }}</p>
        <p class="mt-auto flex items-center gap-1.5 pt-3 text-xs text-muted-foreground">
            <x-icon name="calendar" class="size-3.5" />
            Diterbitkan <time datetime="{{ $pengumuman->diterbitkan_pada->toDateString() }}" class="tabular-nums">{{ $pengumuman->diterbitkan_pada->translatedFormat('d F Y') }}</time>
        </p>
    </div>
</article>
