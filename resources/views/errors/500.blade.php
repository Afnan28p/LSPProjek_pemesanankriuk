<x-layouts.galat kode="500" judul="Terjadi kesalahan di server" pesan="Ada masalah di sisi kami, bukan salahmu. Coba muat ulang beberapa saat lagi. Jika masih terjadi, hubungi admin.">
    <a href="{{ url()->current() }}" onclick="location.reload(); return false;" class="inline-flex h-11 items-center justify-center rounded-full bg-brand px-5 text-sm font-medium text-brand-foreground outline-none hover:bg-brand-hover focus-visible:ring-2 focus-visible:ring-ring">Coba lagi</a>
    <a href="{{ url('/') }}" class="inline-flex h-11 items-center justify-center rounded-full border border-border bg-background px-5 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
