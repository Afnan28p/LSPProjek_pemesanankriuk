@props(['title', 'description' => null, 'icon' => 'inbox', 'maskot' => false])

{{-- Keadaan kosong: selalu beri tahu apa yang terjadi dan apa langkah berikutnya (isi tombol lewat slot).
     maskot: tampilkan maskot Kriyuk sebagai pengganti ikon (halaman pelanggan saja, bukan admin). --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-10 text-center']) }}>
    @if ($maskot)
        <x-logo jenis="maskot" alt="" class="h-auto w-28" />
    @else
        <span class="flex size-10 items-center justify-center rounded-lg bg-muted text-foreground">
            <x-icon :name="$icon" class="size-5" />
        </span>
    @endif
    <h3 class="mt-4 {{ $maskot ? 'font-display text-2xl' : 'text-base font-medium' }}">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-balance text-muted-foreground">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
