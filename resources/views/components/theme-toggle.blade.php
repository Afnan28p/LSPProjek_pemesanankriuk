{{-- Pemilih tema: terang, gelap, atau ikuti sistem. Logikanya ada di resources/js/tema.js (Alpine.data('tema')). --}}
<div x-data="tema" class="relative" x-on:keydown.escape="if (buka) { buka = false; $refs.tombol.focus() }" x-on:click.outside="buka = false">
    <x-button x-ref="tombol" variant="ghost" size="icon" aria-label="Pilih tema" aria-haspopup="true"
              x-on:click="buka = !buka" x-bind:aria-expanded="buka.toString()"
              x-bind:aria-label="'Pilih tema, sekarang: ' + label">
        <x-icon name="sun" x-show="pilihan === 'light'" />
        <x-icon name="moon" x-show="pilihan === 'dark'" x-cloak />
        <x-icon name="monitor" x-show="pilihan === 'system'" x-cloak />
    </x-button>

    <div x-show="buka" x-cloak role="group" aria-label="Pilihan tema"
         class="absolute right-0 z-50 mt-2 w-40 rounded-xl border border-border bg-popover p-1 text-popover-foreground">
        @foreach ([['light', 'Terang', 'sun'], ['dark', 'Gelap', 'moon'], ['system', 'Ikuti sistem', 'monitor']] as [$nilai, $nama, $ikon])
            <button type="button" x-on:click="set('{{ $nilai }}')" x-bind:aria-pressed="(pilihan === '{{ $nilai }}').toString()"
                    class="flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-sm outline-none hover:bg-muted focus-visible:ring-3 focus-visible:ring-ring/50 aria-pressed:bg-muted aria-pressed:font-medium">
                <x-icon :name="$ikon" />
                {{ $nama }}
                <x-icon name="check" class="ml-auto size-4" x-show="pilihan === '{{ $nilai }}'" x-cloak />
            </button>
        @endforeach
    </div>
</div>
