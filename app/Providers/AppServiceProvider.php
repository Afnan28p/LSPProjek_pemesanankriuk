<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Carbon memakai locale Indonesia agar nama hari/bulan tampil dalam Bahasa Indonesia.
        Carbon::setLocale('id');

        // Di luar produksi, mengakses relasi yang belum di-eager-load melempar error (bukan diam-diam
        // menjalankan query tambahan). Ini menangkap masalah N+1 sejak pengembangan. Produksi tidak
        // dibuat error: query berlebih lebih baik daripada halaman rusak.
        Model::preventLazyLoading(! app()->isProduction());

        // @rupiah($harga) di Blade: memanggil helper rupiah() dan meng-escape hasilnya.
        Blade::directive('rupiah', fn (string $ekspresi) => "<?php echo e(rupiah((int) ({$ekspresi}))); ?>");
    }
}
