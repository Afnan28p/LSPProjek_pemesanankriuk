<x-layouts.auth title="Masuk">
    <h1 class="text-xl font-semibold tracking-tight">Masuk ke akun Kriyuk</h1>
    <p class="mt-1 text-sm text-muted-foreground">Contoh layout auth. Formulir masuk sungguhan dibuat di fase otentikasi.</p>

    <form class="mt-6 grid gap-4" onsubmit="return false">
        <x-field label="Email" name="email" required>
            <x-input name="email" type="email" autocomplete="email" />
        </x-field>
        <x-field label="Kata sandi" name="password" required>
            <x-input name="password" type="password" autocomplete="current-password" />
        </x-field>
        <x-button type="submit" variant="brand" class="w-full">Masuk</x-button>
    </form>
</x-layouts.auth>
