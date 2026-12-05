<?php

namespace App\Console\Commands;

use Illuminate\Database\Console\Migrations\MigrateCommand;

/**
 * `php artisan migrate` bawaan Laravel, bedanya tidak menanyakan konfirmasi di produksi bila PRODUKSI_OTOMATIS=true.
 * Alasannya ada di config/produksi.php. Tanpa flag itu perilakunya sama persis dengan bawaan.
 */
class MigrasiOtomatis extends MigrateCommand
{
    public function confirmToProceed($warning = 'Application In Production', $callback = null)
    {
        if (config('produksi.otomatis') === true) {
            return true;
        }

        return parent::confirmToProceed($warning, $callback);
    }
}
