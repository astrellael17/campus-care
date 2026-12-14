<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BerandaController extends Controller
{
    // ==========================================
    // MENAMPILKAN BERANDA CAMPUSCARE
    // ==========================================

    public function index(Request $request)
    {
        return view('pelapor.beranda.index');
    }
}
