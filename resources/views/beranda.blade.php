<x-layouts.app title="Beranda">
    <x-panel>
        <x-slot:title>Beranda (dibuat di Langkah 19)</x-slot:title>
        <x-slot:description>Halaman sementara. Layout, navigasi, toast, dan modal sudah aktif; isi beranda menyusul.</x-slot:description>
        <div class="flex flex-wrap gap-2">
            <x-button variant="brand" href="{{ url('/menu') }}">Lihat menu</x-button>
        </div>
    </x-panel>
</x-layouts.app>
