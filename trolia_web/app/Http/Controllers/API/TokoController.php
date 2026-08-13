<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Toko;

class TokoController extends Controller
{
    public function index()
    {
        $tokos = Toko::where('is_aktif', true)->get();
        return response()->json($tokos);
    }
}
