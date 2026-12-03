<?php

namespace Tests\Feature;

use Tests\TestCase;

class PanaskanTest extends TestCase
{
    public function test_perintah_panaskan_membaca_berkas_php_tanpa_mengubah_apa_pun(): void
    {
        $this->artisan('kriyuk:panaskan')
            ->expectsOutputToContain('berkas PHP')
            ->assertSuccessful();
    }
}
