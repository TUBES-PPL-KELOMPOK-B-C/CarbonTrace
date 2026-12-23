<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PratinjauDemo022 extends Controller
{
    /**
     * Menampilkan ruang pratinjau interaktif (data contoh di peramban, terisolasi dari basis data utama).
     */
    public function __invoke(): View
    {
        return view('demo.index-022');
    }
}
