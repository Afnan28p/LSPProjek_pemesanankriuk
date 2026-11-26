<x-layouts.galat kode="419" judul="Sesi halaman sudah habis" pesan="Halaman ini terlalu lama terbuka, jadi pengamannya kedaluwarsa. Muat ulang halaman, lalu kirim lagi isianmu.">
    <a href="{{ url()->current() }}" onclick="location.reload(); return false;" class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-5 text-sm font-medium text-brand-foreground outline-none hover:bg-brand-hover focus-visible:ring-2 focus-visible:ring-ring">Muat ulang halaman</a>
    <a href="{{ url('/') }}" class="inline-flex h-11 items-center justify-center rounded-full border border-border bg-background px-5 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
