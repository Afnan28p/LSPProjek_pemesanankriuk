<x-layouts.admin title="Dashboard">
    <x-panel>
        <x-slot:title>Dashboard (Langkah 26)</x-slot:title>
        <x-slot:description>Halaman sementara. Ringkasan pesanan, pendapatan, dan menu terlaris menyusul.</x-slot:description>
        <p class="text-sm text-muted-foreground">Kamu masuk sebagai {{ auth()->user()->name }}.</p>
    </x-panel>
</x-layouts.admin>
