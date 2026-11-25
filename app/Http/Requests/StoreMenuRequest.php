<?php

namespace App\Http\Requests;

/** Menambah menu baru. */
class StoreMenuRequest extends SimpanMenuRequest
{
    protected function menuSaatIni(): mixed
    {
        return null;
    }
}
