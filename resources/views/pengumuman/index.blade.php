<x-layouts.app title="Pengumuman">
    <x-panel>
        <x-slot:title>Pengumuman</x-slot:title>
        <x-slot:description>Kabar menu baru, jam buka, dan cara pembayaran dari Kriyuk.</x-slot:description>

        @if ($pengumuman->isEmpty())
            <x-empty-state maskot title="Belum ada pengumuman" description="Pengumuman dari admin akan muncul di sini." icon="megaphone">
                <x-button href="{{ route('menu') }}" variant="outline">Lihat menu</x-button>
            </x-empty-state>
        @else
            <ul class="grid gap-3">
                @foreach ($pengumuman as $p)
                    <li>
                        {{-- Seluruh kartu bisa diklik lewat ::after pada tautan judul (satu elemen fokus per kartu). --}}
                        <article class="relative flex gap-4 rounded-xl border border-border bg-card p-3 text-card-foreground has-focus-within:ring-2 has-focus-within:ring-ring max-sm:gap-3">
                            <div class="w-32 shrink-0 max-sm:w-24">
                                @if ($p->gambar_url)
                                    <img src="{{ $p->gambar_url }}" alt="" loading="lazy" width="256" height="192"
                                         class="aspect-[4/3] w-full rounded-lg border border-line object-cover">
                                @else
                                    <x-image-placeholder :name="$p->judul" class="[&_span]:text-base" />
                                @endif
                            </div>

                            <div class="min-w-0">
                                <time datetime="{{ $p->diterbitkan_pada->toDateString() }}" class="font-mono text-xs text-muted-foreground tabular-nums">{{ $p->diterbitkan_pada->translatedFormat('d F Y') }}</time>
                                <h2 class="mt-0.5 text-base font-medium break-words">
                                    <a href="{{ route('pengumuman.show', $p->slug) }}" class="outline-none after:absolute after:inset-0 after:rounded-xl hover:underline">{{ $p->judul }}</a>
                                </h2>
                                <p class="mt-1 text-sm text-muted-foreground">{{ $p->ringkasan }}</p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $pengumuman->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
