<x-layouts.app title="Pengumuman">
    <x-panel>
        <x-slot:title>Pengumuman</x-slot:title>
        <x-slot:description>Kabar menu baru, jam buka, dan cara pembayaran dari Kriyuk.</x-slot:description>

        @if ($pengumuman->isEmpty())
            <x-empty-state maskot title="Belum ada pengumuman" description="Pengumuman dari admin akan muncul di sini." icon="megaphone">
                <x-button href="{{ route('menu') }}" variant="outline">Lihat menu</x-button>
            </x-empty-state>
        @else
            {{-- Kartu yang sama dengan section "Promo menarik" di beranda. --}}
            <ul class="grid gap-4 sm:grid-cols-2">
                @foreach ($pengumuman as $p)
                    <li><x-kartu-promo :pengumuman="$p" judul="h2" /></li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $pengumuman->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
