<x-layouts.app title="Akun saya">
    <x-panel>
        <x-slot:title>Akun saya</x-slot:title>
        <x-slot:description>Perbarui data kontakmu dan ganti kata sandi kapan saja.</x-slot:description>

        <div class="grid gap-8 md:grid-cols-2">
            {{-- Profil: hanya nama dan nomor HP yang bisa diubah. Email dipakai untuk masuk, jadi dikunci. --}}
            <section aria-labelledby="judul-profil">
                <h2 id="judul-profil" class="text-lg font-medium tracking-tight">Data diri</h2>

                <form method="POST" action="{{ route('akun.profil') }}" class="mt-4 grid gap-4" novalidate>
                    @csrf
                    <x-ringkasan-galat :kolom="['name', 'no_hp']" />
                    @method('PATCH')

                    <x-field label="Nama lengkap" name="name" required>
                        <x-input name="name" value="{{ $user->name }}" autocomplete="name" required />
                    </x-field>

                    <x-field label="Email" name="email" hint="Email tidak bisa diubah karena dipakai untuk masuk.">
                        <x-input name="email" type="email" value="{{ $user->email }}" disabled />
                    </x-field>

                    <x-field label="Nomor HP" name="no_hp" hint="Contoh: 081234567890 atau +6281234567890." required>
                        <x-input name="no_hp" type="tel" inputmode="tel" value="{{ $user->no_hp }}" autocomplete="tel" required />
                    </x-field>

                    <div>
                        <x-button type="submit">Simpan perubahan</x-button>
                    </div>
                </form>
            </section>

            {{-- Ganti kata sandi: wajib mengisi kata sandi saat ini. --}}
            <section aria-labelledby="judul-sandi">
                <h2 id="judul-sandi" class="text-lg font-medium tracking-tight">Ganti kata sandi</h2>

                <form method="POST" action="{{ route('akun.kata-sandi') }}" class="mt-4 grid gap-4" novalidate>
                    @csrf
                    <x-ringkasan-galat :kolom="['current_password', 'password', 'password_confirmation']" />
                    @method('PUT')

                    <x-field label="Kata sandi saat ini" name="current_password" required>
                        <x-password-input name="current_password" autocomplete="current-password" />
                    </x-field>

                    <x-field label="Kata sandi baru" name="password" hint="Minimal 8 karakter dan berbeda dari kata sandi saat ini." required>
                        <x-password-input name="password" />
                    </x-field>

                    <x-field label="Ulangi kata sandi baru" name="password_confirmation" required>
                        <x-password-input name="password_confirmation" />
                    </x-field>

                    <div>
                        <x-button type="submit">Ganti kata sandi</x-button>
                    </div>
                </form>
            </section>
        </div>
    </x-panel>
</x-layouts.app>
