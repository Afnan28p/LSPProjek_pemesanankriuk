{{-- Dirender bila database tidak bisa dihubungi. Tanpa stack trace dan tanpa detail koneksi (host, pengguna, nama database). --}}
<x-layouts.galat kode="503" judul="Database tidak dapat dihubungi" pesan="Aplikasi tidak bisa membaca data saat ini. Data pesanan dan akunmu aman. Coba lagi beberapa saat lagi; jika masih terjadi, hubungi admin.">
    <a href="{{ url()->current() }}" onclick="location.reload(); return false;" class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-5 text-sm font-medium text-brand-foreground outline-none hover:bg-brand-hover focus-visible:ring-2 focus-visible:ring-ring">Coba lagi</a>
    <a href="{{ url('/') }}" class="inline-flex h-11 items-center justify-center rounded-full border border-border bg-background px-5 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
