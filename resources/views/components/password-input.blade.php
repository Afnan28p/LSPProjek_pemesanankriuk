@props(['name', 'autocomplete' => 'new-password'])

{{-- Input kata sandi dengan tombol mata untuk melihat atau menyembunyikan isinya.
     Dipakai di dalam <x-field>, jadi hint dan pesan error tetap tersambung lewat aria-describedby.
     Tombol memakai aria-label tetap dan aria-pressed (bukan label yang berganti-ganti), supaya pembaca layar
     mengumumkan statusnya dengan jelas. --}}
<div class="relative" x-data="{ lihat: false }">
    <x-input :name="$name" type="password" x-bind:type="lihat ? 'text' : 'password'" :autocomplete="$autocomplete" class="pr-11" />

    <button type="button" aria-label="Tampilkan kata sandi" x-on:click="lihat = !lihat" x-bind:aria-pressed="lihat.toString()"
            class="absolute top-1/2 right-0 flex size-11 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring">
        <x-icon name="eye" x-show="!lihat" />
        <x-icon name="eye-off" x-show="lihat" x-cloak />
    </button>
</div>
