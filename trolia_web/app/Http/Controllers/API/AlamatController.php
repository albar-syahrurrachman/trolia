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

        // Sync with ecosystem (Hub Auth API) if user has central UUID (termasuk sinkronisasi penghapusan)
        if (! empty($user->uuid)) {
            try {
                // 1. Tarik daftar alamat aktif dari Hub Auth (Single Source of Truth)
                $hubResult = $this->hubAuth->getUserAddresses($user->uuid);

                if (($hubResult['success'] ?? false) && is_array($hubResult['data'] ?? null)) {
                    $hubAddresses = $hubResult['data'];
                    $activeHubIds = [];

                    foreach ($hubAddresses as $hubAddr) {
                        $hubId = $hubAddr['id'] ?? null;
                        if (! $hubId) {
                            continue;
                        }
                        $activeHubIds[] = (int) $hubId;

                        $existing = $user->alamats()->where('hub_address_id', $hubId)->first();
                        $alamatLengkap = $hubAddr['alamat_lengkap'] ?? ($hubAddr['full_address'] ?? ($hubAddr['detail'] ?? ($hubAddr['address_text'] ?? '')));
                        $namaPenerima = $hubAddr['nama_penerima'] ?? ($hubAddr['recipient_name'] ?? ($user->name ?? 'Penerima'));
                        $nomorWhatsapp = $hubAddr['nomor_whatsapp'] ?? ($hubAddr['recipient_phone'] ?? ($hubAddr['phone'] ?? ($user->phone ?? '081234567890')));
                        $patokan = $hubAddr['patokan'] ?? ($hubAddr['benchmark'] ?? null);
                        $isUtama = (bool) ($hubAddr['is_utama'] ?? ($hubAddr['is_primary'] ?? false));
                        $lat = $hubAddr['latitude'] ?? ($hubAddr['lat'] ?? null);
                        $lng = $hubAddr['longitude'] ?? ($hubAddr['lng'] ?? null);

                        if ($existing) {
                            $existing->update([
                                'label'          => $hubAddr['label'] ?? $existing->label,
                                'nama_penerima'  => $namaPenerima ?: $existing->nama_penerima,
                                'nomor_whatsapp' => $nomorWhatsapp ?: $existing->nomor_whatsapp,
                                'alamat_lengkap' => $alamatLengkap ?: $existing->alamat_lengkap,
                                'patokan'        => $patokan ?? $existing->patokan,
                                'is_utama'       => $isUtama,
                                'latitude'       => $lat ?? $existing->latitude,
                                'longitude'      => $lng ?? $existing->longitude,
                            ]);
                        } else {
                            $user->alamats()->create([
                                'hub_address_id' => $hubId,
                                'label'          => $hubAddr['label'] ?? 'Alamat Tersimpan',
                                'nama_penerima'  => $namaPenerima,
                                'nomor_whatsapp' => $nomorWhatsapp,
                                'alamat_lengkap' => $alamatLengkap,
                                'patokan'        => $patokan,
                                'is_utama'       => $isUtama,
                                'latitude'       => $lat,
                                'longitude'      => $lng,
                            ]);
                        }
                    }

                    // 2. PRUNING: Hapus alamat lokal yang memiliki hub_address_id tetapi sudah tidak ada di Hub Auth
                    // (artinya telah dihapus dari aplikasi ekosistem lain seperti Cukon)
                    $user->alamats()
                        ->whereNotNull('hub_address_id')
                        ->whereNotIn('hub_address_id', $activeHubIds)
                        ->delete();

                    // 3. Cek alamat lokal yang belum memiliki hub_address_id
                    $unSynced = $user->alamats()->whereNull('hub_address_id')->get();
                    foreach ($unSynced as $localAddr) {
                        // Cek apakah sebenarnya sudah ada di Hub Auth berdasarkan kesamaan label & alamat
                        $matchedHub = collect($hubAddresses)->first(function ($ha) use ($localAddr) {
                            $haDetail = $ha['alamat_lengkap'] ?? ($ha['full_address'] ?? ($ha['detail'] ?? ($ha['address_text'] ?? '')));
                            return $ha['label'] === $localAddr->label && $haDetail === $localAddr->alamat_lengkap;
                        });

                        if ($matchedHub && isset($matchedHub['id'])) {
                            $localAddr->update(['hub_address_id' => $matchedHub['id']]);
                        } else {
                            // Dorong ke Hub Auth sebagai alamat baru
                            $pushRes = $this->hubAuth->syncUserAddress($user->uuid, [
                                'label'           => $localAddr->label,
                                'nama_penerima'   => $localAddr->nama_penerima,
                                'recipient_name'  => $localAddr->nama_penerima,
                                'nomor_whatsapp'  => $localAddr->nomor_whatsapp,
                                'nomor_telepon'   => $localAddr->nomor_whatsapp,
                                'recipient_phone' => $localAddr->nomor_whatsapp,
                                'phone'           => $localAddr->nomor_whatsapp,
                                'alamat_lengkap'  => $localAddr->alamat_lengkap,
                                'full_address'    => $localAddr->alamat_lengkap,
                                'detail'          => $localAddr->alamat_lengkap,
                                'address_text'    => $localAddr->alamat_lengkap,
                                'patokan'         => $localAddr->patokan,
                                'benchmark'       => $localAddr->patokan,
                                'latitude'        => $localAddr->latitude,
                                'lat'             => $localAddr->latitude,
                                'longitude'       => $localAddr->longitude,
                                'lng'             => $localAddr->longitude,
                                'is_utama'        => (bool) $localAddr->is_utama,
                                'is_primary'      => (bool) $localAddr->is_utama,
                            ]);

                            if (($pushRes['success'] ?? false) && isset($pushRes['data']['id'])) {
                                $localAddr->update(['hub_address_id' => $pushRes['data']['id']]);
                            }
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

        // Sync to Hub Auth with all alias keys
        if (! empty($user->uuid)) {
            try {
                $hubRes = $this->hubAuth->syncUserAddress($user->uuid, [
                    'label'           => $validated['label'],
                    'nama_penerima'   => $validated['nama_penerima'],
                    'recipient_name'  => $validated['nama_penerima'],
                    'nomor_whatsapp'  => $validated['nomor_whatsapp'],
                    'nomor_telepon'   => $validated['nomor_whatsapp'],
                    'recipient_phone' => $validated['nomor_whatsapp'],
                    'phone'           => $validated['nomor_whatsapp'],
                    'alamat_lengkap'  => $validated['alamat_lengkap'],
                    'full_address'    => $validated['alamat_lengkap'],
                    'detail'          => $validated['alamat_lengkap'],
                    'address_text'    => $validated['alamat_lengkap'],
                    'patokan'         => $patokan,
                    'benchmark'       => $patokan,
                    'latitude'        => $validated['latitude'] ?? null,
                    'lat'             => $validated['latitude'] ?? null,
                    'longitude'       => $validated['longitude'] ?? null,
                    'lng'             => $validated['longitude'] ?? null,
                    'is_utama'        => $isUtama,
                    'is_primary'      => $isUtama,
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
                    'hub_address_id'  => $alamat->hub_address_id,
                    'label'           => $alamat->label,
                    'nama_penerima'   => $alamat->nama_penerima,
                    'recipient_name'  => $alamat->nama_penerima,
                    'nomor_whatsapp'  => $alamat->nomor_whatsapp,
                    'nomor_telepon'   => $alamat->nomor_whatsapp,
                    'recipient_phone' => $alamat->nomor_whatsapp,
                    'phone'           => $alamat->nomor_whatsapp,
                    'alamat_lengkap'  => $alamat->alamat_lengkap,
                    'full_address'    => $alamat->alamat_lengkap,
                    'detail'          => $alamat->alamat_lengkap,
                    'address_text'    => $alamat->alamat_lengkap,
                    'patokan'         => $alamat->patokan,
                    'benchmark'       => $alamat->patokan,
                    'latitude'        => $alamat->latitude,
                    'lat'             => $alamat->latitude,
                    'longitude'       => $alamat->longitude,
                    'lng'             => $alamat->longitude,
                    'is_utama'        => (bool) $alamat->is_utama,
                    'is_primary'      => (bool) $alamat->is_utama,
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

        // Jika hub_address_id belum tersimpan, cari ID-nya di Hub Auth sebelum dihapus
        if (empty($hubAddressId) && ! empty($userUuid)) {
            try {
                $hubList = $this->hubAuth->getUserAddresses($userUuid);
                if (($hubList['success'] ?? false) && is_array($hubList['data'] ?? null)) {
                    foreach ($hubList['data'] as $ha) {
                        $haDetail = $ha['alamat_lengkap'] ?? ($ha['full_address'] ?? ($ha['detail'] ?? ($ha['address_text'] ?? '')));
                        if ($ha['label'] === $alamat->label && $haDetail === $alamat->alamat_lengkap) {
                            $hubAddressId = $ha['id'];
                            break;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Trolia lookup hubAddressId for delete warning: ' . $e->getMessage());
            }
        }

        $wasUtama = $alamat->is_utama;
        $alamat->delete();

        // Hapus dari Hub Auth API secara instan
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
                    'is_primary'     => true,
                    'is_utama'       => true,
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
