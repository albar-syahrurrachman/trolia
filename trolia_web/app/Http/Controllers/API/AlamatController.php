<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Alamat;
use Illuminate\Http\Request;

class AlamatController extends Controller
{
    /**
     * GET /api/alamat
     * List semua alamat milik user yang login, urutkan is_utama desc lalu terbaru
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $alamats = $user->alamats()
            ->orderByDesc('is_utama')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $alamats,
        ]);
    }

    /**
     * POST /api/alamat
     * Tambah alamat baru
     *
     * Validasi: label, nama_penerima, nomor_whatsapp, alamat_lengkap wajib
     * - Jika is_utama = true, set alamat lain menjadi is_utama = false
     * - Jika alamat pertama user, otomatis set is_utama = true
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'label'           => 'required|string|max:100',
            'nama_penerima'   => 'required|string|max:255',
            'nomor_whatsapp'  => 'required|string|regex:/^08[0-9]{8,11}$/',
            'alamat_lengkap'  => 'required|string|min:10',
            'is_utama'        => 'sometimes|boolean',
            'latitude'        => 'sometimes|nullable|numeric|between:-90,90',
            'longitude'       => 'sometimes|nullable|numeric|between:-180,180',
        ]);

        // Cek apakah ini alamat pertama user
        $isFirstAddress = !$user->alamats()->exists();

        // Tentukan is_utama
        // Untuk alamat pertama, selalu set is_utama = true
        // Untuk alamat berikutnya, gunakan nilai dari request (default false)
        if ($isFirstAddress) {
            $isUtama = true;
        } else {
            $isUtama = $validated['is_utama'] ?? false;
        }

        // Jika is_utama = true, set semua alamat lain menjadi is_utama = false
        if ($isUtama) {
            $user->alamats()->update(['is_utama' => false]);
        }

        // Buat alamat baru
        $alamat = $user->alamats()->create([
            'label'          => $validated['label'],
            'nama_penerima'  => $validated['nama_penerima'],
            'nomor_whatsapp' => $validated['nomor_whatsapp'],
            'alamat_lengkap' => $validated['alamat_lengkap'],
            'is_utama'       => $isUtama,
            'latitude'       => $validated['latitude'] ?? null,
            'longitude'      => $validated['longitude'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil ditambahkan',
            'data'    => $alamat,
        ], 201);
    }

    /**
     * PUT /api/alamat/{id}
     * Update alamat (pastikan hanya bisa update alamat milik sendiri)
     *
     * @param Request $request
     * @param Alamat $alamat
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, Alamat $alamat)
    {
        $user = $request->user();

        // Pastikan alamat milik user yang login
        if ($alamat->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah alamat ini',
            ], 403);
        }

        $validated = $request->validate([
            'label'           => 'sometimes|required|string|max:100',
            'nama_penerima'   => 'sometimes|required|string|max:255',
            'nomor_whatsapp'  => 'sometimes|required|string|regex:/^08[0-9]{8,11}$/',
            'alamat_lengkap'  => 'sometimes|required|string|min:10',
            'is_utama'        => 'sometimes|boolean',
            'latitude'        => 'sometimes|nullable|numeric|between:-90,90',
            'longitude'       => 'sometimes|nullable|numeric|between:-180,180',
        ]);

        // Jika is_utama diubah menjadi true, set semua alamat lain menjadi false
        if (isset($validated['is_utama']) && $validated['is_utama'] && !$alamat->is_utama) {
            $user->alamats()->where('id', '!=', $alamat->id)->update(['is_utama' => false]);
        }

        $alamat->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil diperbarui',
            'data'    => $alamat,
        ]);
    }

    /**
     * DELETE /api/alamat/{id}
     * Hapus alamat (pastikan hanya bisa hapus alamat milik sendiri)
     *
     * Jika yang dihapus adalah alamat utama dan masih ada alamat lain,
     * set alamat terbaru menjadi utama otomatis
     *
     * @param Request $request
     * @param Alamat $alamat
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, Alamat $alamat)
    {
        $user = $request->user();

        // Pastikan alamat milik user yang login
        if ($alamat->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menghapus alamat ini',
            ], 403);
        }

        $wasUtama = $alamat->is_utama;
        $alamat->delete();

        // Jika yang dihapus adalah alamat utama, set alamat terbaru menjadi utama
        if ($wasUtama) {
            $latestAlamat = $user->alamats()
                ->orderByDesc('created_at')
                ->first();

            if ($latestAlamat) {
                $latestAlamat->update(['is_utama' => true]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil dihapus',
        ]);
    }

    /**
     * PATCH /api/alamat/{id}/set-utama
     * Set alamat tertentu menjadi utama
     * Otomatis non-aktifkan alamat lain milik user yang sama
     *
     * @param Request $request
     * @param Alamat $alamat
     * @return \Illuminate\Http\JsonResponse
     */
    public function setUtama(Request $request, Alamat $alamat)
    {
        $user = $request->user();

        // Pastikan alamat milik user yang login
        if ($alamat->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah alamat ini',
            ], 403);
        }

        // Set semua alamat lain menjadi is_utama = false
        $user->alamats()
            ->where('id', '!=', $alamat->id)
            ->update(['is_utama' => false]);

        // Set alamat ini menjadi is_utama = true
        $alamat->update(['is_utama' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil ditetapkan sebagai alamat utama',
            'data'    => $alamat,
        ]);
    }
}
