<x-layouts.app title="Menu">
    <x-panel>
        <x-slot:title>Menu (dibuat di Langkah 20)</x-slot:title>
        <x-slot:description>Halaman sementara. Katalog menu dengan filter dan pencarian menyusul.</x-slot:description>
        <p class="text-sm text-muted-foreground">
            @auth
                Kamu masuk sebagai {{ auth()->user()->name }}.
            @else
                Katalog ini dapat dibuka tanpa masuk.
            @endauth
        </p>
    </x-panel>
</x-layouts.app>
