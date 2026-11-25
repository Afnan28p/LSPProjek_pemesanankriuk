{{-- Total dan tombol "Lanjut ke checkout". Hanya tampil bila keranjang berisi. Slot = tombol tambahan di bawahnya.
     Total berasal dari server (dihitung dari harga di database), bukan dihitung di browser. --}}
<div x-cloak x-show="$store.keranjang.items.length > 0" {{ $attributes->merge(['class' => 'grid gap-3']) }}>
    <div class="flex items-baseline justify-between gap-3">
        <span class="text-sm text-muted-foreground">Total (<span class="tabular-nums" x-text="$store.keranjang.jumlah"></span> porsi)</span>
        <output class="font-mono text-lg font-semibold tabular-nums" x-text="$store.keranjang.totalFormat"></output>
    </div>

    {{-- Halaman checkout dibuat di Langkah 22. Tamu otomatis diminta masuk dulu. --}}
    <x-button href="{{ url('/checkout') }}" variant="brand" size="lg" class="w-full">Lanjut ke checkout</x-button>

    {{ $slot }}
</div>
