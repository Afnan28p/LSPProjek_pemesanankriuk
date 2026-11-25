<x-layouts.admin title="Dashboard" :badges="['akun' => 2, 'pesanan' => 5, 'pembayaran' => 1]">
    <div class="grid gap-3 sm:grid-cols-3">
        <x-stat label="Pesanan hari ini" value="12" />
        <x-stat label="Akun menunggu" value="2" />
        <x-stat label="Pendapatan hari ini" :value="rupiah(1250000)" />
    </div>
    <p class="mt-6 text-sm text-muted-foreground">Contoh layout admin: sidebar dengan badge jumlah, header berisi nama admin dan tombol keluar. Di mobile sidebar dibuka lewat tombol menu.</p>
</x-layouts.admin>
