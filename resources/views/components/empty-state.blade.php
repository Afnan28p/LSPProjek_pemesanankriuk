@props(['title', 'description' => null, 'icon' => 'inbox'])

{{-- Keadaan kosong: selalu beri tahu apa yang terjadi dan apa langkah berikutnya (isi tombol lewat slot). --}}
<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-xl border border-dashed border-border px-6 py-10 text-center']) }}>
    <span class="flex size-10 items-center justify-center rounded-lg bg-muted text-foreground">
        <x-icon :name="$icon" class="size-5" />
    </span>
    <h3 class="mt-4 text-base font-medium">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-balance text-muted-foreground">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
