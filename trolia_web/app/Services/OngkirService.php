<?php

namespace App\Services;

use App\Models\Toko;
use Illuminate\Support\Facades\Http;

class OngkirService
{
    /**
     * Ambil toko aktif sebagai origin pengiriman.
     *
     * @throws \Exception jika data toko tidak tersedia atau koordinat tidak lengkap.
     */
    public function getTokoAktif(): Toko
    {
        $toko = Toko::where('is_aktif', true)->first();

        if (!$toko || !$toko->latitude || !$toko->longitude) {
            throw new \Exception('Data lokasi toko belum tersedia');
        }

        return $toko;
    }

    /**
     * Hitung jarak dalam kilometer dari toko ke tujuan.
     *
     * @throws \Exception jika OSRM gagal atau response tidak valid.
     */
    public function hitungJarakKm(float $latitude, float $longitude): float
    {
        $toko = $this->getTokoAktif();
        $jarakMeter = $this->hitungJarakMeter(
            $toko->latitude,
            $toko->longitude,
            $latitude,
            $longitude,
        );

        return $jarakMeter / 1000;
    }

    /**
     * Hitung tarif ongkir berdasarkan tier jarak.
     *
     * - 0 sampai 4 km => Rp 4.000
     * - >4 sampai 8 km => Rp 8.000
     * - >8 km => Rp 10.000
     */
    public function hitungTarifBerdasarkanJarak(float $jarakKm): int
    {
        if ($jarakKm <= 4) {
            return 4000;
        }

        if ($jarakKm <= 8) {
            return 8000;
        }

        return 10000;
    }

    /**
     * Hitung jarak dalam meter via OSRM.
     *
     * @throws \Exception jika permintaan OSRM gagal atau respons tidak valid.
     */
    private function hitungJarakMeter(
        float $originLat,
        float $originLng,
        float $destLat,
        float $destLng,
    ): float {
        $url = "https://router.project-osrm.org/route/v1/driving/{$originLng},{$originLat};{$destLng},{$destLat}";

        $response = Http::timeout(10)->get($url, [
            'overview' => 'false',
        ]);

        if (!$response->successful()) {
            throw new \Exception('OSRM request failed');
        }

        $data = $response->json();

        if (!isset($data['routes'][0]['distance'])) {
            throw new \Exception('Jarak tidak ditemukan dalam response OSRM');
        }

        return (float) $data['routes'][0]['distance'];
    }
}
