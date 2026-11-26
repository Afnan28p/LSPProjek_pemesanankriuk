<x-layouts.auth title="Daftar akun">
    <h1 class="text-xl font-semibold tracking-tight">Daftar akun Kriyuk</h1>
    <p class="mt-1 text-sm text-muted-foreground">
        Daftar dulu, admin kami memverifikasi akunmu biasanya dalam hitungan jam. Setelah diterima, kamu bisa langsung memesan.
    </p>

    {{-- novalidate: pesan kesalahan seragam dalam Bahasa Indonesia dari server, bukan pesan bawaan browser. --}}
    <form method="POST" action="{{ route('daftar.simpan') }}" class="mt-6 grid gap-4" novalidate
          x-data="{ kirim: false }" x-on:submit="kirim = true">
        @csrf
        <x-ringkasan-galat />

        <x-field label="Nama lengkap" name="name" required>
            <x-input name="name" autocomplete="name" placeholder="Budi Santoso" required />
        </x-field>

        <x-field label="Email" name="email" hint="Dipakai untuk masuk ke akunmu." required>
            <x-input name="email" type="email" autocomplete="email" placeholder="nama@email.com" required />
        </x-field>

        <x-field label="Nomor HP" name="no_hp" hint="Contoh: 081234567890 atau +6281234567890. Admin memakainya untuk menghubungimu bila perlu." required>
            <x-input name="no_hp" type="tel" inputmode="tel" autocomplete="tel" placeholder="081234567890" required />
        </x-field>

        <x-field label="Kata sandi" name="password" hint="Minimal 8 karakter." required>
            <x-password-input name="password" />
        </x-field>

        <x-field label="Ulangi kata sandi" name="password_confirmation" required>
            <x-password-input name="password_confirmation" />
        </x-field>

        {{-- Dinonaktifkan setelah ditekan agar pendaftaran tidak terkirim dua kali. --}}
        <x-button type="submit" variant="brand" class="w-full" x-bind:disabled="kirim">Daftar</x-button>
    </form>

    <div class="mt-6 grid gap-1.5 border-t border-line pt-4 text-center text-sm text-muted-foreground">
        <p>Sudah punya akun? <a href="{{ route('login') }}" class="link-underline text-foreground">Masuk</a></p>
        <p>Sudah mendaftar? <a href="{{ route('status-pendaftaran') }}" class="link-underline text-foreground">Cek status pendaftaran</a></p>
    </div>
</x-layouts.auth>
