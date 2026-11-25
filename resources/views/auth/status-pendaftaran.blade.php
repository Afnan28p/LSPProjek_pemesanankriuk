@php
    $hasil = session('hasil');
    $status = $hasil ? \App\Enums\StatusAkun::from($hasil['status']) : null;
@endphp

<x-layouts.auth title="Status pendaftaran">
    <h1 class="text-xl font-semibold tracking-tight">Cek status pendaftaran</h1>
    <p class="mt-1 text-sm text-muted-foreground">
        Masukkan email dan nomor HP yang kamu pakai saat mendaftar. Keduanya harus cocok.
    </p>

    {{-- Tidak ada akun yang cocok: pesan netral, tidak menyebut mana yang salah. --}}
    @if ($errors->has('data'))
        <div role="alert" class="mt-5 flex items-start gap-2 rounded-lg border border-border bg-muted p-3 text-sm">
            <x-icon name="search-x" class="mt-0.5 text-muted-foreground" />
            <p>{{ $errors->first('data') }}</p>
        </div>
    @endif

    @if ($hasil)
        <section class="mt-5 rounded-xl border border-border bg-background p-4" aria-labelledby="judul-hasil">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="judul-hasil" class="text-sm text-muted-foreground">Status pendaftaran</h2>
                    <p class="mt-0.5 font-medium break-words">{{ $hasil['nama'] }}</p>
                </div>
                <x-badge :tone="$status->tone()">{{ $status->label() }}</x-badge>
            </div>

            <dl class="mt-4 grid gap-2 border-t border-line pt-4 text-sm">
                <div>
                    <dt class="text-muted-foreground">Tanggal daftar</dt>
                    <dd>{{ $hasil['didaftar'] }}</dd>
                </div>
                @if ($hasil['diverifikasi'])
                    <div>
                        <dt class="text-muted-foreground">Tanggal verifikasi</dt>
                        <dd>{{ $hasil['diverifikasi'] }}</dd>
                    </div>
                @endif
            </dl>

            @if ($status === \App\Enums\StatusAkun::Menunggu)
                <p class="mt-4 text-sm">Admin sedang memeriksa pendaftaranmu, biasanya selesai dalam hitungan jam. Kamu bisa membuka halaman ini lagi kapan saja.</p>
            @elseif ($status === \App\Enums\StatusAkun::Diterima)
                <p class="mt-4 text-sm">Akunmu sudah aktif. Masuk untuk melihat menu dan membuat pesanan.</p>
                <x-button href="{{ route('login') }}" variant="brand" class="mt-4 w-full">Masuk sekarang</x-button>
            @else
                <div class="mt-4 rounded-lg border border-border bg-muted p-3 text-sm">
                    <p class="font-medium">Catatan admin</p>
                    <p class="mt-1">{{ $hasil['catatan'] ?: 'Admin tidak menuliskan alasan.' }}</p>
                </div>
                <p class="mt-4 text-sm">Pendaftaran dengan email ini tidak dapat dilanjutkan. Kamu bisa mendaftar lagi memakai email lain.</p>
                <x-button href="{{ route('daftar') }}" variant="outline" class="mt-4 w-full">Daftar dengan email lain</x-button>
            @endif
        </section>
    @endif

    <form method="POST" action="{{ route('status-pendaftaran.cek') }}" class="mt-6 grid gap-4" novalidate
          x-data="{ kirim: false }" x-on:submit="kirim = true">
        @csrf
        <x-ringkasan-galat :kolom="['email', 'no_hp']" />

        <x-field label="Email" name="email" required>
            <x-input name="email" type="email" autocomplete="email" placeholder="nama@email.com" required />
        </x-field>

        <x-field label="Nomor HP" name="no_hp" hint="Nomor yang kamu isi saat mendaftar. Contoh: 081234567890." required>
            <x-input name="no_hp" type="tel" inputmode="tel" autocomplete="tel" placeholder="081234567890" required />
        </x-field>

        <x-button type="submit" class="w-full" x-bind:disabled="kirim">{{ $hasil ? 'Cek lagi' : 'Cek status' }}</x-button>
    </form>

    <div class="mt-6 border-t border-line pt-4 text-center text-sm text-muted-foreground">
        <p>Belum punya akun? <a href="{{ route('daftar') }}" class="link-underline text-foreground">Daftar</a></p>
    </div>
</x-layouts.auth>
