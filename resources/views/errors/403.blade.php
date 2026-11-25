@php
    // Pesan bawaan Laravel berbahasa Inggris ("This action is unauthorized.") diganti kalimat Indonesia.
    $pesan = $exception->getMessage();
    if ($pesan === '' || $pesan === 'This action is unauthorized.') {
        $pesan = 'Kamu tidak punya akses ke halaman ini.';
    }

    // Tombol disesuaikan dengan peran bila bisa dibaca; bila session atau database bermasalah, tampilkan tombol umum saja.
    try {
        $pengguna = auth()->user();
    } catch (\Throwable) {
        $pengguna = null;
    }
@endphp

{{-- Akses ditolak (403): salah role, atau policy menolak. --}}
<x-layouts.galat kode="403" judul="Akses ditolak" :pesan="$pesan">
    @if ($pengguna)
        <a href="{{ $pengguna->isAdmin() ? route('admin.dashboard') : route('menu') }}" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground outline-none hover:bg-primary/80 focus-visible:ring-2 focus-visible:ring-ring">{{ $pengguna->isAdmin() ? 'Ke dashboard admin' : 'Ke daftar menu' }}</a>
    @else
        <a href="{{ route('login') }}" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground outline-none hover:bg-primary/80 focus-visible:ring-2 focus-visible:ring-ring">Masuk</a>
    @endif
    <a href="{{ url('/') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-border bg-background px-3 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
