@props([
    'name',
    'title',
    'description' => null,
    'confirm' => false,
    'confirmLabel' => 'Lanjutkan',
    'cancelLabel' => 'Batal',
    'tone' => 'default',
    'action' => null,
    'method' => 'POST',
])

@php
    $idJudul = "modal-{$name}-judul";
    $idDeskripsi = "modal-{$name}-deskripsi";

    // Directive Blade (@js) tidak diproses di dalam atribut tag komponen (<x-button ...>), jadi ekspresi Alpine
    // untuk tombol dibuat di PHP dan dikirim lewat atribut terikat (:x-on:click).
    $aksiLanjut = "\$dispatch('modal-lanjut', ".\Illuminate\Support\Js::from($name)."); \$el.closest('dialog').close()";
@endphp

{{-- Modal memakai elemen <dialog> bawaan browser lewat showModal(), dikendalikan Alpine.
     Alasannya: fokus otomatis terkunci di dalam dialog (isi halaman lain dianggap inert), Esc menutup,
     dan fokus kembali ke tombol pemicu, semuanya bawaan browser sehingga tidak perlu plugin atau kode jebakan fokus sendiri.

     Buka dari mana saja:  x-on:click="$dispatch('modal-buka', 'nama-modal')"
     Tutup lewat kode:     $dispatch('modal-tutup', 'nama-modal')
     Varian konfirmasi:    atribut confirm. Jika ada action, tombol "lanjut" mengirim form (CSRF + method spoofing).
                           Jika tidak, tombol "lanjut" memicu event 'modal-lanjut' (detail = nama modal) lalu menutup. --}}
<dialog x-data
        x-on:modal-buka.window="if ($event.detail === @js($name)) $el.showModal()"
        x-on:modal-tutup.window="if ($event.detail === @js($name)) $el.close()"
        x-on:click="if ($event.target === $el) $el.close()"
        aria-labelledby="{{ $idJudul }}"
        @if ($description) aria-describedby="{{ $idDeskripsi }}" @endif
        {{ $attributes->merge(['class' => 'm-auto w-[calc(100%-2rem)] max-w-md rounded-xl border border-border bg-popover p-0 text-popover-foreground backdrop:bg-black/50']) }}>
    <div class="p-5">
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 id="{{ $idJudul }}" class="text-lg font-medium tracking-tight text-balance">{{ $title }}</h2>
                @if ($description)
                    <p id="{{ $idDeskripsi }}" class="mt-1.5 text-sm text-muted-foreground">{{ $description }}</p>
                @endif
            </div>

            @unless ($confirm)
                <x-button size="icon" variant="ghost" class="-mt-1 -mr-2 shrink-0" aria-label="Tutup" x-on:click="$el.closest('dialog').close()">
                    <x-icon name="x" />
                </x-button>
            @endunless
        </div>

        @if ($slot->isNotEmpty())
            <div class="mt-4 text-sm">{{ $slot }}</div>
        @endif

        @if ($confirm)
            {{-- "Batal" mendapat autofocus: pada konfirmasi yang berbahaya, Enter tidak boleh langsung menjalankan aksinya. --}}
            <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-button variant="outline" autofocus x-on:click="$el.closest('dialog').close()">{{ $cancelLabel }}</x-button>

                @if ($action)
                    <form method="POST" action="{{ $action }}" class="contents">
                        @csrf
                        @if (strtoupper($method) !== 'POST')
                            @method($method)
                        @endif
                        <x-button type="submit" :variant="$tone === 'destructive' ? 'destructive' : 'default'" class="w-full sm:w-auto">{{ $confirmLabel }}</x-button>
                    </form>
                @else
                    <x-button :variant="$tone === 'destructive' ? 'destructive' : 'default'"
                              :x-on:click="$aksiLanjut">{{ $confirmLabel }}</x-button>
                @endif
            </div>
        @elseif (isset($footer) && $footer->isNotEmpty())
            <div class="mt-5 flex justify-end gap-2">{{ $footer }}</div>
        @endif
    </div>
</dialog>
