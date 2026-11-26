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
        <a href="{{ $pengguna->isAdmin() ? route('admin.dashboard') : route('menu') }}" class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-5 text-sm font-medium text-brand-foreground outline-none hover:bg-brand-hover focus-visible:ring-2 focus-visible:ring-ring">{{ $pengguna->isAdmin() ? 'Ke dashboard admin' : 'Ke daftar menu' }}</a>
    @else
        <a href="{{ route('login') }}" class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-5 text-sm font-medium text-brand-foreground outline-none hover:bg-brand-hover focus-visible:ring-2 focus-visible:ring-ring">Masuk</a>
    @endif
    <a href="{{ url('/') }}" class="inline-flex h-11 items-center justify-center rounded-full border border-border bg-background px-5 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
