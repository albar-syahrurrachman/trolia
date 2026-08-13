<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\OngkirService;
use Illuminate\Http\Request;

class OngkirController extends Controller
{
    private OngkirService $ongkirService;

    public function __construct(OngkirService $ongkirService)
    {
        $this->ongkirService = $ongkirService;
    }

    /**
     * POST /api/hitung-ongkir
     * Menghitung ongkos kirim berdasarkan jarak tempuh jalan (OSRM)
     * dari toko ke alamat tujuan pelanggan.
     */
    public function hitung(Request $request)
    {
        $validated = $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        try {
            if ($request->user()->free_ongkir) {
                $toko = $this->ongkirService->getTokoAktif();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'jarak_km' => 0,
                        'ongkir'   => 0,
                        'asal'     => $toko->nama,
                        'tarif_dasar' => 4000,
                        'radius_dasar_km' => 4,
                    ],
                ]);
            }

            $jarakKm = $this->ongkirService->hitungJarakKm(
                $validated['latitude'],
                $validated['longitude'],
            );

            $ongkir = $this->ongkirService->hitungTarifBerdasarkanJarak($jarakKm);

            $toko = $this->ongkirService->getTokoAktif();

            return response()->json([
                'success' => true,
                'data' => [
                    'jarak_km' => round($jarakKm, 2),
                    'ongkir'   => (int) $ongkir,
                    'asal'     => $toko->nama,
                    'tarif_dasar' => 4000,
                    'radius_dasar_km' => 4,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung ongkir: ' . $e->getMessage(),
            ], 500);
        }
    }
}
