<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Bersihkan jejak alert dari test sebelumnya (log alert khusus test dan penanda throttle email), supaya hitungan banner
        // dan pembatasan email tiap test dimulai dari nol.
        foreach (glob(storage_path('framework/testing/alert-*.log')) ?: [] as $berkas) {
            @unlink($berkas);
        }
        @unlink(storage_path('framework/alert-email-terakhir'));
    }
}
