<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Get authenticated user's profile
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();

        if (!empty($user->uuid)) {
            try {
                $shouldSync = $request->query('refresh') === '1'
                    || Cache::add('hub-profile-sync:' . $user->id, true, now()->addSeconds(20));

                if ($shouldSync) {
                    $hubResult = $hubAuthService->getProfileByUuid((string) $user->uuid);
                    if (($hubResult['success'] ?? false) === true) {
                        $hubAuthService->syncLocalUser($user, $hubResult['data']);
                        $user->refresh();
                    } else {
                        Log::warning('ProfileController@show Hub profile sync failed', [
                            'user_id' => $user->id,
                            'status' => $hubResult['status'] ?? null,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('ProfileController@show profile sync failed: ' . $e->getMessage(), [
                    'user_id' => $user->id,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $this->profileData($user),
        ]);
    }

    /**
     * Update user profile (name, tanggal_lahir, jenis_kelamin, status_pernikahan)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'whatsapp' => 'sometimes|nullable|string|max:20',
            'tanggal_lahir' => 'sometimes|nullable|date',
            'jenis_kelamin' => [
                'sometimes',
                'nullable',
                Rule::in(['Laki-laki', 'Perempuan']),
            ],
            'status_pernikahan' => [
                'sometimes',
                'nullable',
                Rule::in(['Belum menikah', 'Sudah menikah', 'Cerai']),
            ],
            // Mitra optional fields
            'foto_ktp' => 'sometimes|nullable|image|mimes:jpeg,png,jpg|max:2048',
            'nama_toko' => 'sometimes|nullable|string|max:255',
            'lokasi_mitra' => 'sometimes|nullable|string',
            'foto_toko' => 'sometimes|nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $hubFields = array_intersect_key($validated, array_flip([
            'name',
            'tanggal_lahir',
            'jenis_kelamin',
            'status_pernikahan',
        ]));
        if ($hubFields !== []) {
            if (empty($user->uuid)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profil belum terhubung ke Hub Auth',
                ], 422);
            }
            $hubResult = $hubAuthService->updateProfile($user->uuid, $hubFields);

            if (($hubResult['success'] ?? false) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => $hubResult['message'] ?? 'Gagal memperbarui profil di Hub Auth',
                ], 502);
            }
        }

        $dataToUpdate = $validated;

        // Handle foto_ktp upload
        if ($request->hasFile('foto_ktp')) {
            if ($user->foto_ktp && Storage::disk('public')->exists($user->foto_ktp)) {
                Storage::disk('public')->delete($user->foto_ktp);
            }
            $path = $request->file('foto_ktp')->store('foto_ktp', 'public');
            $dataToUpdate['foto_ktp'] = $path;
        }

        // Handle foto_toko upload
        if ($request->hasFile('foto_toko')) {
            if ($user->foto_toko && Storage::disk('public')->exists($user->foto_toko)) {
                Storage::disk('public')->delete($user->foto_toko);
            }
            $path = $request->file('foto_toko')->store('foto_toko', 'public');
            $dataToUpdate['foto_toko'] = $path;
        }

        $user->update($dataToUpdate);

        // Determine role: prefer Spatie's getRoleNames(), fallback to users.role
        $role = null;
        if (method_exists($user, 'getRoleNames')) {
            try {
                $role = $user->getRoleNames()->first();
            } catch (\Throwable $e) {
                $role = null;
            }
        }

        if (!$role && isset($user->role)) {
            $role = $user->role;
        }

        // Refresh user to get updated file paths
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'data' => [
                ...$user->toArray(),
                'tanggal_lahir' => $user->tanggal_lahir?->format('Y-m-d'),
                'role' => $role,
                'photo_url' => $user->photo_url,
                'foto_ktp_url' => $user->foto_ktp ? url('storage/' . $user->foto_ktp) : null,
                'foto_toko_url' => $user->foto_toko ? url('storage/' . $user->foto_toko) : null,
            ],
        ]);
    }

    public function requestEmailChange(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($user->id),
            ],
            'password' => ['required', 'string'],
        ]);

        if (!empty($user->uuid)) {
            $hubAuthService = app(HubAuthService::class);
            $hubResult = $hubAuthService->requestEmailChange(
                $user->email,
                $validated['password'],
                $validated['email'],
                (string) $user->uuid
            );

            if (($hubResult['success'] ?? false) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => $hubResult['message'] ?? 'Gagal meminta perubahan email',
                ], $this->hubFailureStatus((int) ($hubResult['status'] ?? 502)));
            }

            return response()->json([
                'success' => true,
                'message' => 'Kode OTP telah dikirim ke email baru',
            ]);
        }

        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password salah',
            ], 401);
        }

        $user->update([
            'email' => $validated['email'],
            'email_verified_at' => null,
        ]);

        $role = null;
        if (method_exists($user, 'getRoleNames')) {
            try {
                $role = $user->getRoleNames()->first();
            } catch (\Throwable $e) {
                $role = null;
            }
        }

        if (!$role && isset($user->role)) {
            $role = $user->role;
        }

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diperbarui. Silakan verifikasi email baru Anda.',
            'data' => [
                ...$user->toArray(),
                'role' => $role,
                'photo_url' => $user->photo_url,
                'foto_ktp_url' => $user->foto_ktp ? url('storage/' . $user->foto_ktp) : null,
                'foto_toko_url' => $user->foto_toko ? url('storage/' . $user->foto_toko) : null,
            ],
        ]);
    }

    public function confirmEmailChange(Request $request)
    {
        $user = $request->user();

        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada proses ganti email yang perlu dikonfirmasi',
            ], 422);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $hubAuthService = app(HubAuthService::class);
        $hubResult = $hubAuthService->confirmEmailChange(
            $user->email,
            $validated['email'],
            $validated['otp'],
            (string) $user->uuid
        );

        if (($hubResult['success'] ?? false) !== true) {
            return response()->json([
                'success' => false,
                'message' => $hubResult['message'] ?? 'Gagal mengonfirmasi perubahan email',
            ], $this->hubFailureStatus((int) ($hubResult['status'] ?? 502)));
        }

        $user->email = $validated['email'];
        $user->email_verified_at = null;
        $user->save();

        $role = null;
        if (method_exists($user, 'getRoleNames')) {
            try {
                $role = $user->getRoleNames()->first();
            } catch (\Throwable $e) {
                $role = null;
            }
        }

        if (!$role && isset($user->role)) {
            $role = $user->role;
        }

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diperbarui. Silakan verifikasi email baru Anda.',
            'data' => [
                ...$user->toArray(),
                'role' => $role,
                'photo_url' => $user->photo_url,
                'foto_ktp_url' => $user->foto_ktp ? url('storage/' . $user->foto_ktp) : null,
                'foto_toko_url' => $user->foto_toko ? url('storage/' . $user->foto_toko) : null,
            ],
        ]);
    }

    public function requestPhoneChange(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();
        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Profil belum terhubung ke Hub Auth',
            ], 422);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'new_phone' => ['required', 'string', 'max:20'],
        ]);

        $result = $hubAuthService->requestPhoneChangeByUuid(
            (string) $user->uuid,
            $validated['password'],
            $validated['new_phone']
        );

        if (($result['success'] ?? false) !== true) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?: 'Gagal meminta perubahan nomor HP',
            ], $this->hubFailureStatus((int) ($result['status'] ?? 502)));
        }

        return response()->json($result['body'], $result['status']);
    }

    public function confirmPhoneChange(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();
        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Profil belum terhubung ke Hub Auth',
            ], 422);
        }

        $validated = $request->validate([
            'new_phone' => ['required', 'string', 'max:20'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $result = $hubAuthService->confirmPhoneChangeByUuid(
            (string) $user->uuid,
            $validated['new_phone'],
            $validated['otp']
        );

        if (($result['success'] ?? false) !== true) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?: 'Gagal mengonfirmasi perubahan nomor HP',
            ], $this->hubFailureStatus((int) ($result['status'] ?? 502)));
        }

        $phone = $result['data']['phone'] ?? null;
        if (!is_string($phone) || trim($phone) === '' || mb_strlen($phone) > 15) {
            return response()->json([
                'success' => false,
                'message' => 'Hub Auth tidak mengembalikan nomor HP yang valid',
            ], 502);
        }

        $phoneInUse = User::where('whatsapp', $phone)
            ->where('id', '!=', $user->id)
            ->exists();
        if ($phoneInUse) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp sudah terdaftar',
            ], 422);
        }

        $user->whatsapp = $phone;
        $user->save();
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => $result['message'] ?: 'Nomor HP berhasil diubah',
            'data' => $this->profileData($user),
        ], $result['status']);
    }

    /**
     * Update user email
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateEmail(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($user->id),
            ],
            'password' => ['required', 'string'],
        ]);

        // Kalau user SUDAH ter-migrasi ke hub, verifikasi & update lewat hub dulu
        if (!empty($user->uuid)) {
            $hubAuthService = app(HubAuthService::class);
            $hubResult = $hubAuthService->updateEmail(
                $user->email,
                $validated['password'],
                $validated['email']
            );

            if (($hubResult['success'] ?? false) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => $hubResult['message'] ?? 'Gagal memperbarui email',
                ], 422);
            }
        } else {
            // User belum ter-migrasi: verifikasi password lokal dulu sebagai
            // pengaman minimal, karena update email tetap butuh konfirmasi identitas
            if (!Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password salah',
                ], 401);
            }
        }

        // Reset email verification when email is changed
        $user->update([
            'email' => $validated['email'],
            'email_verified_at' => null,
        ]);

        // Determine role: prefer Spatie's getRoleNames(), fallback to users.role
        $role = null;
        if (method_exists($user, 'getRoleNames')) {
            try {
                $role = $user->getRoleNames()->first();
            } catch (\Throwable $e) {
                $role = null;
            }
        }

        if (!$role && isset($user->role)) {
            $role = $user->role;
        }

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diperbarui. Silakan verifikasi email baru Anda.',
            'data' => [
                ...$user->toArray(),
                'role' => $role,
                'photo_url' => $user->photo_url,
                'foto_ktp_url' => $user->foto_ktp ? url('storage/' . $user->foto_ktp) : null,
                'foto_toko_url' => $user->foto_toko ? url('storage/' . $user->foto_toko) : null,
            ],
        ]);
    }

    /**
     * Upload profile photo
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFoto(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'foto' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $oldPhoto = $user->foto_profil;

        if ($user->uuid) {
            $hubResult = app(HubAuthService::class)->updateAvatarFromUploadedFile(
                $user->uuid,
                $request->file('foto')
            );

            if (($hubResult['success'] ?? false) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => $hubResult['message'] ?? 'Gagal memperbarui foto profil',
                ], 502);
            }

            $fotoPath = $hubResult['avatar_url'];
        } else {
            // Keep local storage for accounts that have not migrated to hub-auth-api.
            if ($user->foto_profil && Storage::disk('public')->exists($user->foto_profil)) {
                Storage::disk('public')->delete($user->foto_profil);
            }

            $fotoPath = $request->file('foto')->store('foto_profil', 'public');
        }

        $user->update([
            'foto_profil' => $fotoPath,
        ]);

        if ($user->uuid && $oldPhoto && !str_starts_with($oldPhoto, 'http://') && !str_starts_with($oldPhoto, 'https://')) {
            if (Storage::disk('public')->exists($oldPhoto)) {
                Storage::disk('public')->delete($oldPhoto);
            }
        }

        // Refresh user to get updated data including photoUrl accessor
        $user->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui',
            // Determine role: prefer Spatie's getRoleNames(), fallback to users.role
            'data' => (function() use ($user) {
                $role = null;
                if (method_exists($user, 'getRoleNames')) {
                    try {
                        $role = $user->getRoleNames()->first();
                    } catch (\Throwable $e) {
                        $role = null;
                    }
                }

                if (!$role && isset($user->role)) {
                    $role = $user->role;
                }

                return [
                    ...$user->toArray(),
                    'role' => $role,
                    'photo_url' => $user->photo_url,
                    'foto_ktp_url' => $user->foto_ktp ? url('storage/' . $user->foto_ktp) : null,
                    'foto_toko_url' => $user->foto_toko ? url('storage/' . $user->foto_toko) : null,
                ];
            })(),
        ]);
    }

    /**
     * Change user password
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function changePassword(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();

        $validated = $request->validate([
            'old_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (!empty($user->uuid)) {
            $hubResult = $hubAuthService->changePasswordByUuid(
                (string) $user->uuid,
                (string) $user->email,
                $validated['old_password'],
                $validated['new_password'],
                $validated['new_password']
            );

            if (($hubResult['success'] ?? false) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => $hubResult['message'] ?? 'Gagal mengubah kata sandi',
                ], $this->hubFailureStatus((int) ($hubResult['status'] ?? 502)));
            }
        } else {
            if (!Hash::check($validated['old_password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kata sandi lama tidak sesuai',
                ], 422);
            }

            if (Hash::check($validated['new_password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama',
                ], 422);
            }
        }

        // Update password
        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diubah',
        ]);
    }

    public function deleteAccount(Request $request, HubAuthService $hubAuthService)
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Kata sandi wajib diisi untuk konfirmasi penghapusan akun.',
        ]);

        $user = $request->user();

        if (! empty($user->uuid)) {
            $hubResult = $hubAuthService->deleteAccountByUuid((string) $user->uuid, $validated['password']);
            if (($hubResult['success'] ?? false) !== true) {
                return response()->json([
                    'success' => false,
                    'message' => $hubResult['message'] ?? 'Kata sandi salah atau gagal menghapus akun.',
                ], $this->hubFailureStatus((int) ($hubResult['status'] ?? 502)));
            }
        } else {
            if (! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kata sandi yang Anda masukkan salah.',
                ], 422);
            }
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akun Trolia Anda telah berhasil dihapus secara permanen.',
        ]);
    }

    private function profileData(User $user): array
    {
        $role = null;
        if (method_exists($user, 'getRoleNames')) {
            try {
                $role = $user->getRoleNames()->first();
            } catch (\Throwable $e) {
                $role = null;
            }
        }

        if (!$role && isset($user->role)) {
            $role = $user->role;
        }

        return [
            ...$user->toArray(),
            'tanggal_lahir' => $user->tanggal_lahir?->format('Y-m-d'),
            'role' => $role,
            'photo_url' => $user->photo_url,
            'foto_ktp_url' => $user->foto_ktp ? url('storage/' . $user->foto_ktp) : null,
            'foto_toko_url' => $user->foto_toko ? url('storage/' . $user->foto_toko) : null,
        ];
    }

    private function hubFailureStatus(int $status): int
    {
        return match ($status) {
            400, 404, 422, 429 => $status,
            401 => 422,
            default => 502,
        };
    }
}
