@php
    $adaVideo = $pengumuman->video_src !== null;
@endphp

<x-layouts.app :title="$pengumuman->judul">
    <article class="screen-line-top screen-line-bottom border-x border-x-line" aria-labelledby="judul-pengumuman">
        <header class="screen-line-bottom px-4 py-6">
            <p class="text-sm">
                <a href="{{ route('pengumuman.index') }}" class="link-underline text-muted-foreground hover:text-foreground">Semua pengumuman</a>
            </p>
            <h1 id="judul-pengumuman" class="mt-3 text-3xl font-semibold tracking-tight text-balance break-words">{{ $pengumuman->judul }}</h1>

            <p class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                <time datetime="{{ $pengumuman->diterbitkan_pada->toIso8601String() }}" class="tabular-nums">{{ $pengumuman->diterbitkan_pada->translatedFormat('l, d F Y') }}</time>
                <span aria-hidden="true">&middot;</span>
                <span>Ditulis oleh {{ $pengumuman->penulis->name }}</span>
            </p>
        </header>

        <div class="p-4">
            @if ($pengumuman->gambar_url)
                <img src="{{ $pengumuman->gambar_url }}" alt="Gambar untuk pengumuman {{ $pengumuman->judul }}" width="960" height="540"
                     class="aspect-video w-full rounded-xl border border-line object-cover">
            @endif

            {{-- Video: embed YouTube (domain youtube-nocookie, tidak memasang cookie pelacak sebelum diputar) atau file video
                 unggahan. Hanya tautan YouTube yang valid yang dipasang di iframe (lihat Pengumuman::videoSrc). --}}
            @if ($adaVideo)
                <div class="{{ $pengumuman->gambar_url ? 'mt-4' : '' }}">
                    @if ($pengumuman->videoYoutube())
                        <iframe src="{{ $pengumuman->video_src }}" title="Video pengumuman: {{ $pengumuman->judul }}" loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                                class="aspect-video w-full rounded-xl border border-line bg-surface"></iframe>
                    @else
                        <video controls preload="metadata" @if ($pengumuman->gambar_url) poster="{{ $pengumuman->gambar_url }}" @endif
                               class="aspect-video w-full rounded-xl border border-line bg-black">
                            <source src="{{ $pengumuman->video_src }}">
                            Browser kamu tidak mendukung pemutar video. <a href="{{ $pengumuman->video_src }}" class="link-underline">Unduh videonya</a>.
                        </video>
                    @endif
                </div>
            @endif

            {{-- Isi: teks biasa dalam paragraf, di-escape oleh {{ }} (bukan HTML mentah), lebar baca nyaman (maks sekitar 65 karakter). --}}
            <div class="{{ $pengumuman->gambar_url || $adaVideo ? 'mt-6' : '' }} max-w-prose space-y-4 text-base leading-7 break-words">
                <p class="text-lg text-muted-foreground">{{ $pengumuman->ringkasan }}</p>

                @foreach ($pengumuman->paragrafIsi() as $paragraf)
                    <p class="whitespace-pre-line">{{ $paragraf }}</p>
                @endforeach
            </div>

            <div class="mt-8 flex flex-wrap gap-2">
                <x-button href="{{ route('pengumuman.index') }}" variant="outline">Semua pengumuman</x-button>
                <x-button href="{{ route('menu') }}" variant="brand">Lihat menu</x-button>
            </div>
        </div>
    </article>
</x-layouts.app>
