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
    'latar' => 'default',   // default | kuning (popup promo; teks selalu coklat)
    'kelasJudul' => 'text-xl font-extrabold tracking-tight',
])

@php
    $idJudul = "modal-{$name}-judul";
    $idDeskripsi = "modal-{$name}-deskripsi";

    // Directive Blade (@js) tidak diproses di dalam atribut tag komponen (<x-button ...>), jadi ekspresi Alpine
    // untuk tombol dibuat di PHP dan dikirim lewat atribut terikat (:x-on:click).
    $kelasLatar = $latar === 'kuning' ? 'bg-kuning text-kuning-foreground' : 'bg-popover text-popover-foreground';

    $aksiLanjut = "\$dispatch('modal-lanjut', ".\Illuminate\Support\Js::from($name)."); \$el.closest('dialog').close()";
@endphp

{{-- Modal memakai elemen <dialog> bawaan browser lewat showModal(), dikendalikan Alpine.
     Alasannya: fokus otomatis terkunci di dalam dialog (isi halaman lain dianggap inert), Esc menutup,
     dan fokus kembali ke tombol pemicu, semuanya bawaan browser sehingga tidak perlu plugin atau kode jebakan fokus sendiri.
     Desktop: muncul di tengah dengan skala + pudar. Mobile: menjadi bottom sheet dengan pegangan yang bisa diseret ke bawah.
     Isian ber-atribut required yang kosong saat form dikirim: pengiriman dibatalkan, isian ditandai, dan dialog bergetar.

     Buka dari mana saja:  x-on:click="$dispatch('modal-buka', 'nama-modal')"
     Tutup lewat kode:     $dispatch('modal-tutup', 'nama-modal')
     Varian konfirmasi:    atribut confirm. Jika ada action, tombol "lanjut" mengirim form (CSRF + method spoofing).
                           Jika tidak, tombol "lanjut" memicu event 'modal-lanjut' (detail = nama modal) lalu menutup. --}}
<dialog x-data="tarikSheet"
        data-sheet
        x-on:modal-buka.window="if ($event.detail === @js($name)) $el.showModal()"
        x-on:modal-tutup.window="if ($event.detail === @js($name)) $el.close()"
        x-on:click="if ($event.target === $el) $el.close()"
        x-on:submit.capture="periksaWajib($event)"
        aria-labelledby="{{ $idJudul }}"
        @if ($description) aria-describedby="{{ $idDeskripsi }}" @endif
        {{ $attributes->merge(['class' => 'm-auto w-[calc(100%-2rem)] max-w-md rounded-3xl border border-border p-0 shadow-lg '.$kelasLatar.' backdrop:bg-black/55 max-md:mb-0 max-md:max-h-[90dvh] max-md:w-full max-md:max-w-none max-md:rounded-b-none']) }}>
    {{-- Pegangan bottom sheet (hanya mobile): seret ke bawah untuk menutup. --}}
    <div class="flex touch-none justify-center pt-3 pb-1 md:hidden" aria-hidden="true"
         x-on:pointerdown="mulai($event)" x-on:pointermove="geser($event)" x-on:pointerup="lepas()" x-on:pointercancel="lepas()">
        <span class="h-1.5 w-12 rounded-full bg-muted-foreground/40"></span>
    </div>

    {{-- Slot "sampul" (opsional): gambar di kepala popup. Tombol tutup diletakkan di atas gambar dengan latar bulat putih
         supaya tetap terlihat di gambar apa pun. --}}
    @php $adaSampul = isset($sampul) && $sampul->isNotEmpty(); @endphp
    @if ($adaSampul)
        <div class="relative overflow-hidden md:rounded-t-3xl">
            {{ $sampul }}
            @unless ($confirm)
                <button type="button" aria-label="Tutup" x-on:click="$el.closest('dialog').close()"
                        class="absolute top-3 right-3 flex size-11 items-center justify-center rounded-full bg-white/90 text-[#52331B] shadow-md outline-none hover:bg-white focus-visible:ring-2 focus-visible:ring-ring">
                    <x-icon name="x" />
                </button>
            @endunless
        </div>
    @endif

    <div class="p-5 max-md:pt-2 max-md:pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 id="{{ $idJudul }}" class="{{ $kelasJudul }} text-balance">{{ $title }}</h2>
                @if ($description)
                    <p id="{{ $idDeskripsi }}" class="mt-1.5 text-sm {{ $latar === 'kuning' ? '' : 'text-muted-foreground' }}">{{ $description }}</p>
                @endif
            </div>

            @unless ($confirm || $adaSampul)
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
                <x-button variant="outline" pill autofocus x-on:click="$el.closest('dialog').close()">{{ $cancelLabel }}</x-button>

                @if ($action)
                    <form method="POST" action="{{ $action }}" class="contents">
                        @csrf
                        @if (strtoupper($method) !== 'POST')
                            @method($method)
                        @endif
                        <x-button type="submit" pill :variant="$tone === 'destructive' ? 'destructive' : 'default'" class="w-full sm:w-auto">{{ $confirmLabel }}</x-button>
                    </form>
                @else
                    <x-button pill :variant="$tone === 'destructive' ? 'destructive' : 'default'"
                              :x-on:click="$aksiLanjut">{{ $confirmLabel }}</x-button>
                @endif
            </div>
        @elseif (isset($footer) && $footer->isNotEmpty())
            <div class="mt-5 flex flex-wrap justify-end gap-2">{{ $footer }}</div>
        @endif
    </div>
</dialog>
