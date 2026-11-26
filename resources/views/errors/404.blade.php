<x-layouts.galat kode="404" sapaan="Kukuruyuk? Halaman ini kabur dari kandang." judul="Halaman tidak ditemukan" pesan="Alamat yang kamu buka tidak ada atau sudah dipindahkan. Periksa lagi alamatnya, atau mulai dari beranda.">
    @include('errors._tombol')
    <a href="{{ url('/menu') }}" class="inline-flex h-11 items-center justify-center rounded-full border border-border bg-background px-5 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Lihat menu</a>
</x-layouts.galat>
