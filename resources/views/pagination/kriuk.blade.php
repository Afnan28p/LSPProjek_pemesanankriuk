{{-- Tampilan pagination Kriyuk: berbahasa Indonesia dan memakai token desain (kontras AA di mode terang dan gelap).
     Menggantikan tampilan bawaan Laravel yang berbahasa Inggris. Didaftarkan di AppServiceProvider (Paginator::defaultView). --}}
@if ($paginator->hasPages())
    @php
        $kelasTombol = 'inline-flex h-11 min-w-11 items-center justify-center gap-1 rounded-lg border border-border bg-background px-2 text-sm outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p class="text-sm text-muted-foreground">
            Menampilkan
            <span class="font-medium text-foreground tabular-nums">{{ $paginator->firstItem() }}</span>
            sampai
            <span class="font-medium text-foreground tabular-nums">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-medium text-foreground tabular-nums">{{ $paginator->total() }}</span>
            hasil
        </p>

        <ul class="flex flex-wrap items-center justify-center gap-1">
            {{-- Sebelumnya --}}
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $kelasTombol }} pointer-events-none opacity-50" aria-disabled="true">
                        <x-icon name="chevron-left" />{{ __('pagination.previous') }}
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $kelasTombol }}">
                        <x-icon name="chevron-left" />{{ __('pagination.previous') }}
                    </a>
                @endif
            </li>

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="px-1 text-muted-foreground" aria-hidden="true">{{ $element }}</li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $halaman => $url)
                        <li class="max-sm:hidden">
                            @if ($halaman == $paginator->currentPage())
                                <span aria-current="page" class="{{ $kelasTombol }} border-primary bg-primary text-primary-foreground hover:bg-primary">{{ $halaman }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $kelasTombol }}" aria-label="Ke halaman {{ $halaman }}">{{ $halaman }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Di layar sempit hanya tampil "Halaman X dari Y" sebagai pengganti deretan nomor. --}}
            <li class="px-2 text-sm text-muted-foreground sm:hidden">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</li>

            {{-- Berikutnya --}}
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $kelasTombol }}">
                        {{ __('pagination.next') }}<x-icon name="chevron-right" />
                    </a>
                @else
                    <span class="{{ $kelasTombol }} pointer-events-none opacity-50" aria-disabled="true">
                        {{ __('pagination.next') }}<x-icon name="chevron-right" />
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
