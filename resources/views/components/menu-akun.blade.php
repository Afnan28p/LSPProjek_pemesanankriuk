@php
    $user = auth()->user();
    $namaDepan = \Illuminate\Support\Str::of($user->name)->before(' ');
@endphp

{{-- Menu akun di header untuk pengguna yang sudah login. Keluar memakai form POST (bukan tautan GET). --}}
<div x-data="{ buka: false }" class="relative" x-on:keydown.escape="if (buka) { buka = false; $refs.tombol.focus() }" x-on:click.outside="buka = false">
    <x-button x-ref="tombol" variant="ghost" size="sm" class="max-sm:size-11 max-sm:px-0" aria-haspopup="true"
              x-on:click="buka = !buka" x-bind:aria-expanded="buka.toString()" aria-label="Menu akun {{ $user->name }}">
        <x-icon name="user" />
        <span class="max-w-24 truncate max-sm:hidden">{{ $namaDepan }}</span>
        <x-icon name="chevron-down" class="size-3 text-muted-foreground max-sm:hidden" />
    </x-button>

    <div x-show="buka" x-cloak role="group" aria-label="Menu akun"
         class="absolute right-0 z-50 mt-2 w-60 rounded-xl border border-border bg-popover p-1 text-popover-foreground">
        <div class="border-b border-line px-2 py-2">
            <p class="truncate text-sm font-medium">{{ $user->name }}</p>
            <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
        </div>

        <ul class="py-1">
            @if ($user->isAdmin())
                <li><a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 rounded-lg px-2 py-2.5 text-sm outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"><x-icon name="layout-dashboard" />Dashboard admin</a></li>
            @else
                <li><a href="{{ url('/pesanan') }}" class="flex items-center gap-2 rounded-lg px-2 py-2.5 text-sm outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"><x-icon name="receipt-text" />Pesanan saya</a></li>
                <li><a href="{{ route('akun') }}" class="flex items-center gap-2 rounded-lg px-2 py-2.5 text-sm outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"><x-icon name="user" />Akun saya</a></li>
            @endif
        </ul>

        <form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-1">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-2 py-2.5 text-sm outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">
                <x-icon name="log-out" />
                Keluar
            </button>
        </form>
    </div>
</div>
