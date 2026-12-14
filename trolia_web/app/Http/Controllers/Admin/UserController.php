<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $role = request('role', 'pelanggan');
        $users = User::with('roles')
            ->whereHas('roles', fn($q) => $q->where('name', $role))
            ->get();

        $activeRole = $role;
        return view('admin.users.index', compact('users', 'activeRole'));
    }

    public function data()
    {
        $role = request('role', 'pelanggan');
        $users = User::with('roles')
            ->whereHas('roles', fn($q) => $q->where('name', $role))
            ->get();

        return response()->json(
            $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'whatsapp' => $user->whatsapp,
                    'whatsapp_local' => $user->whatsapp ? format_phone_local($user->whatsapp) : null,
                    'alamat' => $user->alamat,
                    'tanggal_lahir' => $user->tanggal_lahir,
                    'jenis_kelamin' => $user->jenis_kelamin,
                    'status_pernikahan' => $user->status_pernikahan,
                    'created_at' => $user->created_at->toIso8601String(),
                    'roles' => $user->roles->map(fn($r) => ['name' => $r->name]),
                    'member_tier' => $user->member_tier ?? 'bronze',
                    'free_ongkir' => (bool) $user->free_ongkir,
                ];
            })
        );
    }

    public function show(User $user)
    {
        $user->load('roles');
        return view('admin.users.show', compact('user'));
    }

    public function store(Request $request, HubAuthService $hubAuthService)
    {
        try {
            $validated = $request->validate([
                'name'     => 'required|string|regex:/^[a-zA-Z\\s]+$/|max:255',
                'whatsapp' => 'required|regex:/^[0-9]+$/|max:15|unique:users,whatsapp',
                'email'    => 'required|email|regex:/@gmail\\.com$/|unique:users,email',
                'password' => 'required|min:8',
                'role'     => 'required|in:pelanggan,mitra,kurir',
                'member_tier' => ['nullable', 'in:bronze,silver,gold'],
                'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
            ], [
                'name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
                'whatsapp.regex' => 'Nomor telepon hanya boleh berisi angka.',
                'whatsapp.unique' => 'Nomor telepon sudah terdaftar.',
                'email.regex' => 'Email harus menggunakan format @gmail.com.',
                'email.unique' => 'Email sudah terdaftar.',
                'password.min' => 'Kata sandi minimal 8 karakter.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $e->errors(),
            ], 422);
        }

        try {
            $user = User::create([
                'name'     => $validated['name'],
                'whatsapp' => $validated['whatsapp'],
                'alamat'   => $request->alamat ?? '',
                'email'    => $validated['email'],
                'password' => Hash::make($validated['password']),
                'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
                'member_tier' => $validated['member_tier'] ?? 'bronze',
            ]);

            $role = Role::where('name', $validated['role'])
                ->where('guard_name', 'api')
                ->firstOrFail();
            $user->assignRole($role);

            $hubPhone = preg_replace('/^0/', '62', $validated['whatsapp']);
            $hubResult = $hubAuthService->registerExisting([
                'name'     => $user->name,
                'email'    => $user->email,
                'phone'    => $hubPhone,
                'password' => $user->password,
            ]);

            if (($hubResult['success'] ?? false) === true && !empty($hubResult['uuid'])) {
                $user->uuid = $hubResult['uuid'];
                $user->save();
            } else {
                \Illuminate\Support\Facades\Log::warning('Admin UserController@store failed to sync user to Hub Auth', [
                    'user_id' => $user->id,
                    'email'   => $user->email,
                    'result'  => $hubResult,
                ]);
            }

            return response()->json(['success' => true, 'message' => 'Akun berhasil dibuat'], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal membuat akun: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, User $user, HubAuthService $hubAuthService)
    {
        try {
            $validated = $request->validate([
                'name'     => 'required|string|regex:/^[a-zA-Z\\s]+$/|max:255',
                'whatsapp' => ['required', 'regex:/^[0-9]+$/', 'max:15', Rule::unique('users', 'whatsapp')->ignore($user->id)],
                'email'    => ['required', 'email', 'regex:/@gmail\\.com$/', Rule::unique('users', 'email')->ignore($user->id)],
                'password' => 'nullable|min:8',
                'tanggal_lahir' => 'nullable|date',
                'member_tier' => ['nullable', 'in:bronze,silver,gold'],
                'jenis_kelamin' => 'nullable|in:Laki-laki,Perempuan',
                'status_pernikahan' => 'nullable|in:Belum menikah,Sudah menikah,Cerai',
                'nama_toko' => 'nullable|string|max:255',
                'lokasi_mitra' => 'nullable|string|max:500',
                'foto_ktp' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'foto_toko' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            ], [
                'name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
                'whatsapp.regex' => 'Nomor telepon hanya boleh berisi angka.',
                'whatsapp.unique' => 'Nomor telepon sudah terdaftar.',
                'email.regex' => 'Email harus menggunakan format @gmail.com.',
                'email.unique' => 'Email sudah terdaftar.',
                'password.min' => 'Kata sandi minimal 8 karakter.',
                'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
                'status_pernikahan.in' => 'Status pernikahan tidak valid.',
                'foto_ktp.image' => 'Foto KTP harus berupa gambar.',
                'foto_ktp.mimes' => 'Foto KTP hanya diperbolehkan format jpeg, png, atau jpg.',
                'foto_ktp.max' => 'Ukuran foto KTP maksimal 2MB.',
                'foto_toko.image' => 'Foto Toko harus berupa gambar.',
                'foto_toko.mimes' => 'Foto Toko hanya diperbolehkan format jpeg, png, atau jpg.',
                'foto_toko.max' => 'Ukuran foto Toko maksimal 2MB.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $e->errors(),
            ], 422);
        }

        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Profil belum terhubung ke Hub Auth',
            ], 422);
        }
        $hubResult = $hubAuthService->updateProfile($user->uuid, [
            'name' => $validated['name'],
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? $user->tanggal_lahir?->format('Y-m-d'),
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? $user->jenis_kelamin,
            'status_pernikahan' => $validated['status_pernikahan'] ?? $user->status_pernikahan,
        ]);
        if (($hubResult['success'] ?? false) !== true) {
            return response()->json([
                'success' => false,
                'message' => $hubResult['message'] ?? 'Gagal memperbarui profil di Hub Auth',
            ], 502);
        }

        try {
            $user->name = $validated['name'];
            $user->whatsapp = $validated['whatsapp'];
            $user->email = $validated['email'];
            $user->tanggal_lahir = $validated['tanggal_lahir'] ?? $user->tanggal_lahir;
            $user->jenis_kelamin = $validated['jenis_kelamin'] ?? $user->jenis_kelamin;
            $user->status_pernikahan = $validated['status_pernikahan'] ?? $user->status_pernikahan;
            $user->member_tier = $validated['member_tier'] ?? ($user->member_tier ?? 'bronze');
            $user->nama_toko = $validated['nama_toko'] ?? $user->nama_toko;
            $user->lokasi_mitra = $validated['lokasi_mitra'] ?? $user->lokasi_mitra;

            if ($request->hasFile('foto_ktp')) {
                if ($user->foto_ktp && Storage::disk('public')->exists($user->foto_ktp)) {
                    Storage::disk('public')->delete($user->foto_ktp);
                }
                $user->foto_ktp = $request->file('foto_ktp')->store('foto_ktp', 'public');
            }

            if ($request->hasFile('foto_toko')) {
                if ($user->foto_toko && Storage::disk('public')->exists($user->foto_toko)) {
                    Storage::disk('public')->delete($user->foto_toko);
                }
                $user->foto_toko = $request->file('foto_toko')->store('foto_toko', 'public');
            }

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
            }

            $user->save();

            return response()->json(['success' => true, 'message' => 'Data pengguna berhasil diperbarui'], 200);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal memperbarui data: ' . $e->getMessage()], 500);
        }
    }

    public function toggleFreeOngkir(Request $request, User $user)
    {
        $validated = $request->validate([
            'free_ongkir' => 'required|boolean',
        ]);

        $user->free_ongkir = $validated['free_ongkir'];
        $user->save();

        return response()->json([
            'success' => true,
            'message' => $user->free_ongkir ? 'Free ongkir diaktifkan untuk ' . $user->name : 'Free ongkir dinonaktifkan untuk ' . $user->name,
            'free_ongkir' => $user->free_ongkir,
        ]);
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect('/admin/users')->with('success', 'User berhasil dihapus');
    }
}
