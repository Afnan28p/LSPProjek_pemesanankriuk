@php
    $detik = (int) (($exception->getHeaders()['Retry-After'] ?? 60));
@endphp

{{-- Halaman bila terlalu banyak permintaan (throttle). Menggantikan halaman bawaan Laravel yang berbahasa Inggris. --}}
<x-layouts.auth title="Terlalu banyak percobaan">
    <h1 class="text-xl font-semibold tracking-tight">Terlalu banyak percobaan</h1>
    <p class="mt-2 text-sm text-muted-foreground">
        Demi keamanan, jumlah percobaan dibatasi. Tunggu sekitar <span class="font-mono tabular-nums">{{ $detik }}</span> detik, lalu coba lagi.
    </p>
    <x-button href="{{ url()->previous() }}" variant="outline" class="mt-5 w-full">Kembali</x-button>
</x-layouts.auth>
