<x-layouts.galat kode="419" judul="Sesi halaman sudah habis" pesan="Halaman ini terlalu lama terbuka, jadi pengamannya kedaluwarsa. Muat ulang halaman, lalu kirim lagi isianmu.">
    <a href="{{ url()->current() }}" onclick="location.reload(); return false;" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground outline-none hover:bg-primary/80 focus-visible:ring-2 focus-visible:ring-ring">Muat ulang halaman</a>
    <a href="{{ url('/') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-border bg-background px-3 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
