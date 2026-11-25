<x-layouts.galat kode="503" judul="Layanan sedang tidak tersedia" pesan="Kriuk sedang dalam perawatan atau terlalu sibuk. Coba lagi dalam beberapa menit.">
    <a href="{{ url()->current() }}" onclick="location.reload(); return false;" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground outline-none hover:bg-primary/80 focus-visible:ring-2 focus-visible:ring-ring">Coba lagi</a>
    <a href="{{ url('/') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-border bg-background px-3 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Ke beranda</a>
</x-layouts.galat>
