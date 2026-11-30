<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Alamat;
use App\Services\HubAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AlamatController extends Controller
{
    public function __construct(
        protected HubAuthService $hubAuth
    ) {}

    /**
     * GET /api/alamat
     * List semua alamat milik user yang login, urutkan is_utama desc lalu terbaru
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Sync with ecosystem (Hub Auth API) if user has central UUID
        if (! empty($user->uuid)) {
            try {
                $hubResult = $this->hubAuth->getUserAddresses($user->uuid);
                if (($hubResult['success'] ?? false) && is_array($hubResult['data'] ?? null)) {
                    foreach ($hubResult['data'] as $hubAddr) {
                        $hubId = $hubAddr['id'] ?? null;
                        if (! $hubId) {
                            continue;
                        }

                        $existing = $user->alamats()->where('hub_address_id', $hubId)->first();
                        $alamatLengkap = $hubAddr['alamat_lengkap'] ?? ($hubAddr['full_address'] ?? ($hubAddr['detail'] ?? ''));
                        $namaPenerima = $hubAddr['nama_penerima'] ?? ($hubAddr['recipient_name'] ?? ($user->name ?? 'Penerima'));
                        $nomorWhatsapp = $hubAddr['nomor_whatsapp'] ?? ($hubAddr['recipient_phone'] ?? ($user->phone ?? '081234567890'));
                        $patokan = $hubAddr['patokan'] ?? ($hubAddr['benchmark'] ?? null);
                        $isUtama = (bool) ($hubAddr['is_utama'] ?? ($hubAddr['is_primary'] ?? false));
                        $lat = $hubAddr['latitude'] ?? ($hubAddr['lat'] ?? null);
                        $lng = $hubAddr['longitude'] ?? ($hubAddr['lng'] ?? null);

                        if ($existing) {
                            $existing->update([
                                'label' => $hubAddr['label'] ?? $existing->label,
                                'nama_penerima' => $namaPenerima ?: $existing->nama_penerima,
                                'nomor_whatsapp' => $nomorWhatsapp ?: $existing->nomor_whatsapp,
                                'alamat_lengkap' => $alamatLengkap ?: $existing->alamat_lengkap,
                                'patokan' => $patokan ?? $existing->patokan,
                                'is_utama' => $isUtama,
                                'latitude' => $lat ?? $existing->latitude,
                                'longitude' => $lng ?? $existing->longitude,
                            ]);
                        } else {
                            $user->alamats()->create([
                                'hub_address_id' => $hubId,
                                'label' => $hubAddr['label'] ?? 'Alamat Tersimpan',
                                'nama_penerima' => $namaPenerima,
                                'nomor_whatsapp' => $nomorWhatsapp,
                                'alamat_lengkap' => $alamatLengkap,
                                'patokan' => $patokan,
                                'is_utama' => $isUtama,
                                'latitude' => $lat,
                                'longitude' => $lng,
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Trolia AlamatController index sync warning: ' . $e->getMessage());
            }
        }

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
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'label'           => 'required|string|max:100',
            'nama_penerima'   => 'required|string|max:255',
            'nomor_whatsapp'  => 'required|string|regex:/^08[0-9]{8,11}$/',
            'alamat_lengkap'  => 'required|string|min:10',
            'patokan'         => 'sometimes|nullable|string|max:255',
            'benchmark'       => 'sometimes|nullable|string|max:255',
            'is_utama'        => 'sometimes|boolean',
            'latitude'        => 'sometimes|nullable|numeric|between:-90,90',
            'longitude'       => 'sometimes|nullable|numeric|between:-180,180',
        ]);

        $isFirstAddress = ! $user->alamats()->exists();

        if ($isFirstAddress) {
            $isUtama = true;
        } else {
            $isUtama = $validated['is_utama'] ?? false;
        }

        if ($isUtama) {
            $user->alamats()->update(['is_utama' => false]);
        }

        $patokan = $validated['patokan'] ?? ($validated['benchmark'] ?? null);

        $alamat = $user->alamats()->create([
            'label'          => $validated['label'],
            'nama_penerima'  => $validated['nama_penerima'],
            'nomor_whatsapp' => $validated['nomor_whatsapp'],
            'alamat_lengkap' => $validated['alamat_lengkap'],
            'patokan'        => $patokan,
            'is_utama'       => $isUtama,
            'latitude'       => $validated['latitude'] ?? null,
            'longitude'      => $validated['longitude'] ?? null,
        ]);

        // Sync to Hub Auth
        if (! empty($user->uuid)) {
            try {
                $hubRes = $this->hubAuth->syncUserAddress($user->uuid, [
                    'label' => $validated['label'],
                    'recipient_name' => $validated['nama_penerima'],
                    'recipient_phone' => $validated['nomor_whatsapp'],
                    'full_address' => $validated['alamat_lengkap'],
                    'benchmark' => $patokan,
                    'latitude' => $validated['latitude'] ?? null,
                    'longitude' => $validated['longitude'] ?? null,
                    'is_primary' => $isUtama,
                ]);

                if (($hubRes['success'] ?? false) && isset($hubRes['data']['id'])) {
                    $alamat->update(['hub_address_id' => $hubRes['data']['id']]);
                }
            } catch (\Throwable $e) {
                Log::warning('Trolia AlamatController store sync warning: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil ditambahkan',
            'data'    => $alamat->fresh(),
        ], 201);
    }

    /**
     * PUT /api/alamat/{id}
     * Update alamat
     */
    public function update(Request $request, Alamat $alamat)
    {
        $user = $request->user();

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
            'patokan'         => 'sometimes|nullable|string|max:255',
            'benchmark'       => 'sometimes|nullable|string|max:255',
            'is_utama'        => 'sometimes|boolean',
            'latitude'        => 'sometimes|nullable|numeric|between:-90,90',
            'longitude'       => 'sometimes|nullable|numeric|between:-180,180',
        ]);

        if (isset($validated['is_utama']) && $validated['is_utama'] && ! $alamat->is_utama) {
            $user->alamats()->where('id', '!=', $alamat->id)->update(['is_utama' => false]);
        }

        if (array_key_exists('benchmark', $validated) && ! array_key_exists('patokan', $validated)) {
            $validated['patokan'] = $validated['benchmark'];
        }
        unset($validated['benchmark']);

        $alamat->update($validated);

        // Sync to Hub Auth
        if (! empty($user->uuid)) {
            try {
                $this->hubAuth->syncUserAddress($user->uuid, [
                    'hub_address_id' => $alamat->hub_address_id,
                    'label' => $alamat->label,
                    'recipient_name' => $alamat->nama_penerima,
                    'recipient_phone' => $alamat->nomor_whatsapp,
                    'full_address' => $alamat->alamat_lengkap,
                    'benchmark' => $alamat->patokan,
                    'latitude' => $alamat->latitude,
                    'longitude' => $alamat->longitude,
                    'is_primary' => (bool) $alamat->is_utama,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Trolia AlamatController update sync warning: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil diperbarui',
            'data'    => $alamat->fresh(),
        ]);
    }

    /**
     * DELETE /api/alamat/{id}
     * Hapus alamat
     */
    public function destroy(Request $request, Alamat $alamat)
    {
        $user = $request->user();

        if ($alamat->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menghapus alamat ini',
            ], 403);
        }

        $hubAddressId = $alamat->hub_address_id;
        $userUuid = $user->uuid;

        $wasUtama = $alamat->is_utama;
        $alamat->delete();

        if ($hubAddressId && ! empty($userUuid)) {
            try {
                $this->hubAuth->deleteUserAddress($userUuid, (int) $hubAddressId);
            } catch (\Throwable $e) {
                Log::warning('Trolia AlamatController destroy sync warning: ' . $e->getMessage());
            }
        }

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
     */
    public function setUtama(Request $request, Alamat $alamat)
    {
        $user = $request->user();

        if ($alamat->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengubah alamat ini',
            ], 403);
        }

        $user->alamats()
            ->where('id', '!=', $alamat->id)
            ->update(['is_utama' => false]);

        $alamat->update(['is_utama' => true]);

        if (! empty($user->uuid) && $alamat->hub_address_id) {
            try {
                $this->hubAuth->syncUserAddress($user->uuid, [
                    'hub_address_id' => $alamat->hub_address_id,
                    'is_primary' => true,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Trolia AlamatController setUtama sync warning: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil ditetapkan sebagai alamat utama',
            'data'    => $alamat->fresh(),
        ]);
    }
}
