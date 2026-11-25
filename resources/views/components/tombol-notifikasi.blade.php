@props(['untuk' => 'perubahan di halaman ini'])

{{-- Meminta izin notifikasi browser (Notification API). Setelah diizinkan, polling yang sudah ada juga memunculkan notifikasi
     sistem saat tab tidak sedang dilihat. Browser tanpa dukungan atau izin yang sudah ditolak: tombol tidak tampil. --}}
<div x-data="izinNotifikasi" x-cloak {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2 text-sm']) }}>
    <template x-if="izin === 'default'">
        <x-button variant="kuning" pill size="sm" x-on:click="minta()"><x-icon name="bell-ring" /> Aktifkan notifikasi</x-button>
    </template>
    <template x-if="izin === 'granted'">
        <p class="inline-flex items-center gap-1.5 text-muted-foreground"><x-icon name="bell" class="text-brand-text" /> Notifikasi browser aktif untuk {{ $untuk }}.</p>
    </template>
</div>
