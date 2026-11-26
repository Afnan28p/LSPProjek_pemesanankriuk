<x-layouts.auth title="Masuk">
    <h1 class="text-xl font-semibold tracking-tight">Masuk ke akun Kriyuk</h1>
    <p class="mt-1 text-sm text-muted-foreground">Masuk untuk memesan menu dan memantau status pesananmu.</p>

    {{-- Kredensial benar tetapi akun belum diterima: jelaskan statusnya dan arahkan ke halaman cek status. --}}
    @if ($errors->has('akun'))
        <div role="alert" class="mt-5 rounded-lg border border-border bg-muted p-3 text-sm">
            <p class="flex items-start gap-2">
                <x-icon name="clock" class="mt-0.5 text-muted-foreground" />
                <span>{{ $errors->first('akun') }}</span>
            </p>
            <a href="{{ route('status-pendaftaran') }}" class="link-underline mt-2 inline-block font-medium">Cek status pendaftaran</a>
        </div>
    @endif

    <form method="POST" action="{{ route('login.proses') }}" class="mt-6 grid gap-4" novalidate
          x-data="{ kirim: false }" x-on:submit="kirim = true">
        @csrf
        <x-ringkasan-galat :kolom="['email', 'password']" />

        <x-field label="Email" name="email" required>
            <x-input name="email" type="email" autocomplete="email" placeholder="nama@email.com" required />
        </x-field>

        <x-field label="Kata sandi" name="password" required>
            <x-password-input name="password" autocomplete="current-password" />
        </x-field>

        <x-checkbox name="ingat">Ingat saya di perangkat ini</x-checkbox>

        <x-button type="submit" variant="brand" class="w-full" x-bind:disabled="kirim">Masuk</x-button>
    </form>

    <div class="mt-6 grid gap-1.5 border-t border-line pt-4 text-center text-sm text-muted-foreground">
        <p>Belum punya akun? <a href="{{ route('daftar') }}" class="link-underline text-foreground">Daftar</a></p>
        <p>Sudah mendaftar? <a href="{{ route('status-pendaftaran') }}" class="link-underline text-foreground">Cek status pendaftaran</a></p>
    </div>
</x-layouts.auth>
