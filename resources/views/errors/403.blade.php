@php
    // Pesan bawaan Laravel berbahasa Inggris ("This action is unauthorized.") diganti kalimat Indonesia.
    $pesan = $exception->getMessage();
    if ($pesan === '' || $pesan === 'This action is unauthorized.') {
        $pesan = 'Kamu tidak punya akses ke halaman ini.';
    }
@endphp

{{-- Halaman bila akses ditolak (403): salah role, atau policy menolak. --}}
<x-layouts.app title="Akses ditolak">
    <x-panel>
        <x-slot:title>Akses ditolak</x-slot:title>
        <x-slot:description>{{ $pesan }}</x-slot:description>
        <div class="flex flex-wrap gap-2">
            @auth
                <x-button href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('menu') }}" variant="outline">
                    {{ auth()->user()->isAdmin() ? 'Ke dashboard admin' : 'Ke daftar menu' }}
                </x-button>
            @else
                <x-button href="{{ route('login') }}" variant="outline">Masuk</x-button>
            @endauth
        </div>
    </x-panel>
</x-layouts.app>
